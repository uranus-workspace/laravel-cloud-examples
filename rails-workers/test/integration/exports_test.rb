require "test_helper"

class ExportsTest < ActionDispatch::IntegrationTest
  include ActiveJob::TestHelper

  test "an export is queued, not built in the request" do
    assert_enqueued_with(job: ExportJob) do
      post "/exports", params: { seconds: 0 }
    end

    assert_response :accepted
    assert_equal "queued", response.parsed_body["status"]
  end

  test "the job marks the export done and says who ran it" do
    export = Export.create!(seconds: 0)

    perform_enqueued_jobs { ExportJob.perform_later(export) }

    export.reload
    assert_equal "done", export.status
    assert_equal 1, export.attempts
    assert_match(/pid \d+/, export.handled_by)
  end
end
