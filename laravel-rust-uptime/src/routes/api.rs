use laravel::prelude::*;

use crate::http::handlers::monitors;

pub fn routes(route: &mut Router) {
    route.get("/monitors", monitors::api_index);
}
