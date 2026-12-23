use laravel::prelude::*;

use crate::http::handlers::monitors;

pub fn routes(route: &mut Router) {
    route.get("/", monitors::index);
    route.post("/monitors", monitors::store);

    route.fallback(async || laravel::abort(404));
}
