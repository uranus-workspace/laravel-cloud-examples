class StatsController < ApplicationController
  def show
    render json: {
      exports: Export.group(:status).count,
      heartbeats: Heartbeat.count,
      last_heartbeat: Heartbeat.maximum(:created_at)&.iso8601,
      solid_queue_processes: SolidQueue::Process.pluck(:kind, :hostname)
    }
  end
end
