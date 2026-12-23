package accounts

import (
	"go.laravel.com/db"
	"go.laravel.com/validation"
	"go.laravel.com/validation/rule"
	"go.laravel.com/web"

	"app/books"
	"app/ledger"
)

type StoreAccount struct {
	Name     string `json:"name"`
	Kind     string `json:"kind"`
	Currency string `json:"currency"`
}

func (f *StoreAccount) Rules() validation.Rules {
	return validation.For(f,
		rule.Field(&f.Name, rule.Required, rule.Max(255)),
		rule.Field(&f.Kind, rule.Required, rule.In("asset", "liability", "equity", "income", "expense")),
		rule.Field(&f.Currency, rule.Required, rule.Size(3), rule.Uppercase),
	)
}

func Index(r *web.Request) *web.Response {
	balances, err := books.Balances(r)
	if err != nil {
		return web.Fail(err)
	}

	return web.JSON(map[string]any{"data": balances})
}

func Store(r *web.Request) *web.Response {
	form, err := r.Validate[StoreAccount]()
	if err != nil {
		return web.Fail(err)
	}

	account, err := books.CreateAccount(r, ledger.Account{
		Name: form.Name, Kind: ledger.Kind(form.Kind), Currency: form.Currency,
	})
	if db.IsUniqueViolation(err) {
		return web.Invalid("name", "There is already an account with this name.")
	}
	if err != nil {
		return web.Fail(err)
	}

	return web.Created(account)
}
