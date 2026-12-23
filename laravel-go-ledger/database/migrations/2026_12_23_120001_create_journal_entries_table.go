package migrations

import (
	"context"

	"go.laravel.com/schema"
)

func createJournalEntriesTable(ctx context.Context) error {
	return schema.Create(ctx, "journal_entries", func(table *schema.Blueprint) {
		table.ID()
		table.Date("entry_date")
		table.String("memo")
		// A client that retries a request sends the same key, and the unique
		// index makes sure the entry is written once.
		table.String("idempotency_key").Length(100).Nullable().Unique()
		table.Timestamps()

		table.Index("entry_date", "id")
	})
}
