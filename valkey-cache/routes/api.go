package routes

import (
	laravel "go.laravel.com"
	"go.laravel.com/config"
	"go.laravel.com/middleware"
	"go.laravel.com/routing"
	"go.laravel.com/web"

	"app/handlers/toppages"
)

func API(route *routing.Router, cfg *config.Config) {
	route.Get("/version", version)

	route.Get("/top-pages", toppages.Show)
	// Refreshing runs the slow query, so each client gets five a minute.
	route.Post("/top-pages/refresh", toppages.Refresh).
		Middleware(middleware.ThrottlePerMinute(5))
}

func version(*web.Request) *web.Response {
	return web.JSON(map[string]string{"laravel": laravel.Version})
}
