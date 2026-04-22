# ER-диаграмма

```mermaid
erDiagram
    GENRE ||--o{ FILM : classifies
    FILM ||--o{ MOVIE_SESSION : scheduled
    CINEMA_HALL ||--o{ MOVIE_SESSION : hosts
    VISITOR ||--o{ PURCHASE : makes
    PURCHASE ||--o{ TICKET : contains
    MOVIE_SESSION ||--o{ TICKET : includes

    GENRE {
        int id_genre PK
        varchar name
        varchar description
    }

    FILM {
        int id_film PK
        varchar title
        int duration
        varchar age_rating
        year release_year
        varchar poster_path
        int id_genre FK
    }

    CINEMA_HALL {
        int id_hall PK
        int hall_number
        int capacity
        varchar format
        varchar screen_type
    }

    MOVIE_SESSION {
        int id_session PK
        date session_date
        time session_time
        decimal ticket_price
        int id_film FK
        int id_hall FK
    }

    VISITOR {
        int id_visitor PK
        varchar surname
        varchar name
        varchar patronymic
        varchar phone_number
        varchar email
    }

    PURCHASE {
        int id_purchase PK
        datetime purchase_datetime
        decimal total_amount
        int id_visitor FK
    }

    TICKET {
        int id_ticket PK
        int row_number
        int seat_number
        decimal price
        int id_purchase FK
        int id_session FK
    }
```

Эта же структура будет построена в phpMyAdmin Designer автоматически после импорта `sql/01_create_database.sql`, потому что в скрипте уже заданы внешние ключи.
