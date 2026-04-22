# Доказательство Соединения Без Потерь Информации

## Предметная область

В системе "Кинотеатр" используются сущности:

- жанр (`Genre`)
- фильм (`Film`)
- зал (`CinemaHall`)
- сеанс (`MovieSession`)
- посетитель (`Visitor`)
- покупка (`Purchase`)
- билет (`Ticket`)

## Множество отношений

- `Film(ID_film, Title, Duration, Age_rating, Release_year, Poster_path, ID_genre)`
- `Genre(ID_genre, Name, Description)`
- `CinemaHall(ID_hall, Hall_number, Capacity, Format, Screen_type)`
- `MovieSession(ID_session, Session_date, Session_time, Ticket_price, ID_film, ID_hall)`
- `Visitor(ID_visitor, Surname, Name, Patronymic, Phone_number, Email)`
- `Purchase(ID_purchase, Purchase_datetime, Total_amount, ID_visitor)`
- `Ticket(ID_ticket, Row_number, Seat_number, Price, ID_purchase, ID_session)`

## Ключевые функциональные зависимости

- `ID_film -> Title, Duration, Age_rating, Release_year, Poster_path, ID_genre`
- `ID_genre -> Name, Description`
- `ID_hall -> Hall_number, Capacity, Format, Screen_type`
- `ID_session -> Session_date, Session_time, Ticket_price, ID_film, ID_hall`
- `ID_visitor -> Surname, Name, Patronymic, Phone_number, Email`
- `ID_purchase -> Purchase_datetime, Total_amount, ID_visitor`
- `ID_ticket -> Row_number, Seat_number, Price, ID_purchase, ID_session`

Из последней зависимости и по цепочке внешних ключей следует, что:

- `ID_ticket -> ID_session -> ID_film -> ID_genre`
- `ID_ticket -> ID_session -> ID_hall`
- `ID_ticket -> ID_purchase -> ID_visitor`

Следовательно, `ID_ticket` определяет все атрибуты универсального отношения и является минимальным суперключом для рассматриваемого набора атрибутов.

## Доказательство по ER-методу

Разложение универсального отношения построено по связям типа `1:M`:

- `Genre 1:M Film`
- `Film 1:M MovieSession`
- `CinemaHall 1:M MovieSession`
- `Visitor 1:M Purchase`
- `Purchase 1:M Ticket`
- `MovieSession 1:M Ticket`

При каждом соединении пересечение отношений содержит ключ одной из таблиц:

- `Film ∩ Genre = ID_genre`, а `ID_genre` - ключ таблицы `Genre`
- `MovieSession ∩ Film = ID_film`, а `ID_film` - ключ таблицы `Film`
- `MovieSession ∩ CinemaHall = ID_hall`, а `ID_hall` - ключ таблицы `CinemaHall`
- `Purchase ∩ Visitor = ID_visitor`, а `ID_visitor` - ключ таблицы `Visitor`
- `Ticket ∩ Purchase = ID_purchase`, а `ID_purchase` - ключ таблицы `Purchase`
- `Ticket ∩ MovieSession = ID_session`, а `ID_session` - ключ таблицы `MovieSession`

По критерию беспотерянного соединения: если пересечение двух отношений функционально определяет хотя бы одно из них, то соединение является беспотерянным.

В нашей схеме это условие выполняется на каждом шаге. Так как схема образует дерево соединений без циклов и все связи реализованы через первичные и внешние ключи, всё разложение обладает свойством соединения без потерь информации.

## Вывод

Свойство соединения без потерь информации выполняется, потому что:

1. все отношения связаны по PK/FK;
2. пересечение каждой пары содержит ключ одной из таблиц;
3. универсальное отношение можно восстановить естественными соединениями без появления ложных кортежей.
