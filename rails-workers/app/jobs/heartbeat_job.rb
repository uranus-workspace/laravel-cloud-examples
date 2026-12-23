class HeartbeatJob < ApplicationJob
  queue_as :default

  def perform
    Heartbeat.create!(host: Socket.gethostname)
  end
end
