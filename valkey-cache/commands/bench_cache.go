package commands

import (
	"context"
	"flag"
	"fmt"
	"slices"
	"strings"
	"time"

	"go.laravel.com/cache"
	"go.laravel.com/console"

	"app/stats"
)

// BenchCache times reads and writes against each cache store, and the top
// pages query itself, so you can see what a cache hit saves.
type BenchCache struct {
	stores string
	n      int
}

func (*BenchCache) Name() string        { return "cache:bench" }
func (*BenchCache) Description() string { return "Time cache reads and writes per store, and the query they replace" }

func (b *BenchCache) Flags(flags *flag.FlagSet) {
	flags.StringVar(&b.stores, "stores", "memory,database,redis", "Comma-separated `stores` to test")
	flags.IntVar(&b.n, "ops", 500, "Operations per store")
}

func (b *BenchCache) Run(ctx context.Context, c *console.Console) error {
	top, err := stats.Compute(ctx)
	if err != nil {
		return err
	}

	for _, name := range strings.Split(b.stores, ",") {
		store := cache.Use(name)
		var puts, gets []time.Duration

		for i := range b.n {
			key := fmt.Sprintf("bench:%d", i)

			start := time.Now()
			if err := store.Put(ctx, key, top, time.Minute); err != nil {
				return fmt.Errorf("%s put: %w", name, err)
			}
			puts = append(puts, time.Since(start))

			start = time.Now()
			if _, _, err := store.Get[stats.TopPages](ctx, key); err != nil {
				return fmt.Errorf("%s get: %w", name, err)
			}
			gets = append(gets, time.Since(start))
		}

		c.Linef("%-9s get p50 %s p95 %s p99 %s | put p50 %s p95 %s", name,
			pct(gets, 50), pct(gets, 95), pct(gets, 99), pct(puts, 50), pct(puts, 95))
	}

	c.Linef("query     %d ms for the top pages (once)", top.TookMS)

	return nil
}

func pct(d []time.Duration, p int) string {
	s := slices.Clone(d)
	slices.Sort(s)

	return fmt.Sprintf("%.2fms", float64(s[(len(s)-1)*p/100].Microseconds())/1000)
}
