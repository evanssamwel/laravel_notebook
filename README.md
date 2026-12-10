# Laravel Notebook

## Run with Docker

```sh
docker compose up --build
```

Open [http://localhost:8080](http://localhost:8080), register or sign in, and create a journal. Start a new entry from the journal page; entries are dated and saved automatically as you write. Use **Customize this journal** to choose its paper color and writing font.

Stop the app with `docker compose down`. Diary data is kept in the Docker `database` volume.
