// Command app is a small notes API used in the Uranus tutorial
// "Deploying a Go web service to Laravel Cloud".
//
//	./app          serve HTTP on $PORT
//	./app migrate  apply the SQL files in migrations/ and exit
package main

import (
	"context"
	"embed"
	"encoding/json"
	"errors"
	"log/slog"
	"net/http"
	"os"
	"os/signal"
	"sync/atomic"
	"syscall"
	"time"

	"github.com/jackc/pgx/v5/pgxpool"
)

//go:embed migrations/*.sql
var migrations embed.FS

func main() {
	log := slog.New(slog.NewJSONHandler(os.Stdout, nil))
	ctx := context.Background()

	db, err := pgxpool.New(ctx, os.Getenv("DATABASE_URL"))
	if err != nil {
		log.Error("database config", "err", err)
		os.Exit(1)
	}
	defer db.Close()

	if len(os.Args) > 1 && os.Args[1] == "migrate" {
		if err := migrate(ctx, db, log); err != nil {
			log.Error("migrate", "err", err)
			os.Exit(1)
		}
		return
	}

	if err := serve(db, log); err != nil {
		log.Error("serve", "err", err)
		os.Exit(1)
	}
}

func serve(db *pgxpool.Pool, log *slog.Logger) error {
	var ready atomic.Bool

	mux := http.NewServeMux()

	// Liveness: is the process up? Never touch the database here.
	mux.HandleFunc("GET /healthz", func(w http.ResponseWriter, r *http.Request) {
		w.Write([]byte("ok"))
	})

	// Readiness: can this instance serve a real request right now?
	mux.HandleFunc("GET /readyz", func(w http.ResponseWriter, r *http.Request) {
		ctx, cancel := context.WithTimeout(r.Context(), 2*time.Second)
		defer cancel()
		if !ready.Load() || db.Ping(ctx) != nil {
			http.Error(w, "not ready", http.StatusServiceUnavailable)
			return
		}
		w.Write([]byte("ready"))
	})

	mux.HandleFunc("GET /notes", func(w http.ResponseWriter, r *http.Request) {
		rows, err := db.Query(r.Context(), `SELECT id, body, created_at FROM notes ORDER BY id DESC LIMIT 50`)
		if err != nil {
			http.Error(w, err.Error(), http.StatusInternalServerError)
			return
		}
		defer rows.Close()
		type note struct {
			ID        int64     `json:"id"`
			Body      string    `json:"body"`
			CreatedAt time.Time `json:"created_at"`
		}
		notes := []note{}
		for rows.Next() {
			var n note
			if err := rows.Scan(&n.ID, &n.Body, &n.CreatedAt); err != nil {
				http.Error(w, err.Error(), http.StatusInternalServerError)
				return
			}
			notes = append(notes, n)
		}
		json.NewEncoder(w).Encode(notes)
	})

	mux.HandleFunc("POST /notes", func(w http.ResponseWriter, r *http.Request) {
		var in struct {
			Body string `json:"body"`
		}
		if err := json.NewDecoder(r.Body).Decode(&in); err != nil || in.Body == "" {
			http.Error(w, `send {"body": "..."}`, http.StatusBadRequest)
			return
		}
		var id int64
		if err := db.QueryRow(r.Context(), `INSERT INTO notes (body) VALUES ($1) RETURNING id`, in.Body).Scan(&id); err != nil {
			http.Error(w, err.Error(), http.StatusInternalServerError)
			return
		}
		w.WriteHeader(http.StatusCreated)
		json.NewEncoder(w).Encode(map[string]int64{"id": id})
	})

	port := os.Getenv("PORT")
	if port == "" {
		port = "8000"
	}
	// No host: Go listens on IPv4 and IPv6, and Laravel Cloud connects over IPv6.
	srv := &http.Server{Addr: ":" + port, Handler: mux, ReadHeaderTimeout: 10 * time.Second}

	ctx, stop := signal.NotifyContext(context.Background(), syscall.SIGTERM, os.Interrupt)
	defer stop()

	errc := make(chan error, 1)
	go func() { errc <- srv.ListenAndServe() }()
	ready.Store(true)
	log.Info("listening", "port", port)

	select {
	case err := <-errc:
		return err
	case <-ctx.Done():
	}

	// Keep this below the environment's graceful shutdown timeout.
	timeout := 25 * time.Second
	if v, err := time.ParseDuration(os.Getenv("SHUTDOWN_TIMEOUT")); err == nil {
		timeout = v
	}
	log.Info("shutting down", "timeout", timeout.String())
	ready.Store(false)
	shutdownCtx, cancel := context.WithTimeout(context.Background(), timeout)
	defer cancel()
	if err := srv.Shutdown(shutdownCtx); err != nil && !errors.Is(err, http.ErrServerClosed) {
		return err
	}
	return nil
}
