// Package stats answers the one slow question this app asks: which pages
// were viewed most in the last 30 days.
package stats

import (
	"context"
	"time"

	"go.laravel.com/cache"
	"go.laravel.com/db"
)

const Key = "stats:top-pages"

type Page struct {
	Path  string `db:"path" json:"path"`
	Views int64  `db:"views" json:"views"`
}

type TopPages struct {
	Pages      []Page    `json:"pages"`
	ComputedAt time.Time `json:"computed_at"`
	TookMS     int64     `json:"took_ms"`
}

// Compute runs the query. On a million rows it takes long enough that
// nobody should wait for it on every request.
func Compute(ctx context.Context) (TopPages, error) {
	start := time.Now()
	pages, err := db.Select[Page](ctx, `
		select path, count(*) as views
		from page_views
		where viewed_at >= ?
		group by path
		order by views desc, path
		limit 10`, time.Now().Add(-30*24*time.Hour))
	if err != nil {
		return TopPages{}, err
	}

	return TopPages{Pages: pages, ComputedAt: time.Now().UTC(), TookMS: time.Since(start).Milliseconds()}, nil
}

// Cached serves the stored answer. For the first minute it is returned as is.
// Up to ten minutes it is still returned at once, and a background goroutine
// computes a new one. After that, the next request waits for Compute.
func Cached(ctx context.Context) (TopPages, error) {
	return cache.Flexible(ctx, Key, time.Minute, 10*time.Minute, Compute)
}

// Refresh recomputes the answer now. The lock makes sure two people pressing
// the button at once run the query once, on every instance.
func Refresh(ctx context.Context) (TopPages, bool, error) {
	var fresh TopPages

	ran, err := cache.Lock("stats:refresh", 30*time.Second).Run(ctx, func(ctx context.Context) error {
		var err error
		if fresh, err = Compute(ctx); err != nil {
			return err
		}

		return cache.Put(ctx, Key, fresh, 10*time.Minute)
	})

	return fresh, ran, err
}
