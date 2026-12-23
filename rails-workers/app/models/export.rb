class Export < ApplicationRecord
  def as_json(*)
    {
      id: id,
      status: status,
      attempts: attempts,
      created_at: created_at.iso8601,
      finished_at: finished_at&.iso8601,
      seconds_in_queue: finished_at && (finished_at - created_at).round(1),
      handled_by: handled_by
    }
  end
end
