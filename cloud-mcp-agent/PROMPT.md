Deploy the app in the laravel-go-ledger folder of uranus-workspace/laravel-cloud-examples
to Laravel Cloud, in us-east-2, in the organization I name below.

- Create a Laravel MySQL cluster with the Dev preset and attach its database.
- Make sure the deploy command runs the migrations, and turn the scheduler on.
- Turn push-to-deploy off, because the repository holds other apps.
- Deploy, then prove it works: run `./app books:check`, start the server inside a
  command on 127.0.0.1:9100, and post one balanced entry, the same entry again
  with the same Idempotency-Key, and one entry that does not balance.
- Report how long each deploy took and where the time went.
- Then stop the environment and the database, and list their ids for me to delete.
