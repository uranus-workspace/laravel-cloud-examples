class ExportsController < ApplicationController
  def create
    export = Export.create!(seconds: params.fetch(:seconds, 2).to_i)
    ExportJob.perform_later(export)

    render json: export, status: :accepted
  end

  def show
    render json: Export.find(params[:id])
  end
end
