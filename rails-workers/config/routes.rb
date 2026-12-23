Rails.application.routes.draw do
  get "up" => "rails/health#show", as: :rails_health_check

  resources :exports, only: [ :create, :show ]
  get "stats" => "stats#show"
end
