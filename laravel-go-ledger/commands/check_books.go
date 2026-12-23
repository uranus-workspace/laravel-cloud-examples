package commands

import (
	"context"

	"go.laravel.com/console"

	"app/books"
)

// CheckBooks looks for entries whose lines do not add up to zero. The app
// never writes one, so a hit means someone changed the rows by hand.
type CheckBooks struct{}

func (*CheckBooks) Name() string        { return "books:check" }
func (*CheckBooks) Description() string { return "List entries whose lines do not add up to zero" }

func (*CheckBooks) Run(ctx context.Context, c *console.Console) error {
	ids, err := books.Unbalanced(ctx)
	if err != nil {
		return err
	}

	if len(ids) > 0 {
		c.Errorf("%d entries do not balance: %v", len(ids), ids)

		return console.Exit(1)
	}

	c.Success("Every entry balances.")

	return nil
}
