class ExportJob < ApplicationJob
  queue_as :default

  def perform(export)
    export.update!(status: "running", attempts: export.attempts + 1)

    # Stands in for the slow part: building a file, calling an API.
    sleep export.seconds

    export.update!(status: "done", finished_at: Time.current, handled_by: worker_name)
  end

  private

  # bin/jobs and the Puma plugin both run jobs in a child process, so the
  # parent's command line says which one did the work.
  def worker_name
    parent = File.read("/proc/#{Process.ppid}/cmdline").tr("\0", " ").strip rescue "unknown"
    "#{Socket.gethostname} pid #{Process.pid} (parent: #{parent.first(60)})"
  end
end
