package commands

import (
	"context"
	"flag"

	"go.laravel.com/console"
	"go.laravel.com/db"
)

// SeedViews fills page_views with fake traffic so the top pages query has
// something slow to chew on. A few pages get most of the views, like a real site.
type SeedViews struct {
	rows int
}

func (*SeedViews) Name() string        { return "views:seed" }
func (*SeedViews) Description() string { return "Insert fake page views spread over the last 60 days" }

func (s *SeedViews) Flags(flags *flag.FlagSet) {
	flags.IntVar(&s.rows, "rows", 1_000_000, "How many `rows` to insert")
}

func (s *SeedViews) Run(ctx context.Context, c *console.Console) error {
	result, err := db.Exec(ctx, `
		insert into page_views (path, viewed_at)
		select '/page/' || floor(power(random(), 3) * 100)::int,
		       now() - random() * interval '60 days'
		from generate_series(1, ?)`, s.rows)
	if err != nil {
		return err
	}

	n, _ := result.RowsAffected()
	c.Successf("Inserted %d page views.", n)

	return nil
}
