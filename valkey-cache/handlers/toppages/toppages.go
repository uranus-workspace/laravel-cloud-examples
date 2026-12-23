package toppages

import (
	"net/http"

	"go.laravel.com/web"

	"app/stats"
)

func Show(r *web.Request) *web.Response {
	top, err := stats.Cached(r)
	if err != nil {
		return web.Fail(err)
	}

	return web.JSON(top)
}

func Refresh(r *web.Request) *web.Response {
	top, ran, err := stats.Refresh(r)
	if err != nil {
		return web.Fail(err)
	}
	if !ran {
		return web.JSON(map[string]string{"message": "A refresh is already running."}).WithStatus(http.StatusConflict)
	}

	return web.JSON(top)
}
