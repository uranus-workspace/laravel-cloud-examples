package migrations

import (
	"context"

	"go.laravel.com/schema"
)

func createPageViewsTable(ctx context.Context) error {
	return schema.Create(ctx, "page_views", func(table *schema.Blueprint) {
		table.ID()
		table.String("path")
		table.Timestamp("viewed_at")

		table.Index("viewed_at")
	})
}
