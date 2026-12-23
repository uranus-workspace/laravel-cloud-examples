package migrations

import (
	"context"

	"go.laravel.com/schema"
)

func createJournalLinesTable(ctx context.Context) error {
	return schema.Create(ctx, "journal_lines", func(table *schema.Blueprint) {
		table.ID()
		table.ForeignID("journal_entry_id").Constrained().CascadeOnDelete()
		table.ForeignID("account_id").Constrained()
		// Cents, never a float: 0.1 + 0.2 is not 0.3 in floating point.
		table.BigInteger("amount_minor")

		table.Index("account_id", "journal_entry_id")
	})
}
