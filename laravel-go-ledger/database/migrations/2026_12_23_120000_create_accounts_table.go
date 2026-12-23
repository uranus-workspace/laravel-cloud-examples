package migrations

import (
	"context"

	"go.laravel.com/schema"
)

func createAccountsTable(ctx context.Context) error {
	return schema.Create(ctx, "accounts", func(table *schema.Blueprint) {
		table.ID()
		table.String("name")
		table.Enum("kind", "asset", "liability", "equity", "income", "expense")
		table.Char("currency").Length(3)
		table.Timestamps()

		table.Unique("name")
	})
}
