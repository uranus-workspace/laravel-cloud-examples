class CreateExports < ActiveRecord::Migration[8.1]
  def change
    create_table :exports do |t|
      t.string :status, null: false, default: "queued"
      t.integer :attempts, null: false, default: 0
      t.integer :seconds, null: false, default: 2
      t.string :handled_by
      t.datetime :finished_at

      t.timestamps
    end
  end
end
