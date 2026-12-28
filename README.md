# Awards Desk

A WordPress plugin for running an awards programme. The public nominates, staff approve, judges score in private, and staff see a ranked table they can export.

This is a demo project. The sample awards and people are invented. It was built with help from an AI assistant (Claude).

## Try it in your browser

[Open the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/kene-agu/awards-desk/main/blueprint.json)

It starts a private copy of WordPress in your browser, using WordPress Playground, and logs you in as an administrator. Nothing you change is seen by anyone else. The first load can take a minute.

## Install

1. In WordPress go to **Plugins > Add New > Upload Plugin** and choose `awards-desk.zip`.
2. Activate it.
3. Go to **Awards > Nominations** and press **Load demo content**.
4. To add a judge, create a user with the role **Awards Judge**.

## Shortcodes

| Shortcode | What it shows |
| --- | --- |
| `[awards_categories]` | Every category and its closing date |
| `[awards_nominate]` | The public nomination form |
| `[awards_judging]` | The scoring page, for judges only |

## How it is built

- **Categories** are a custom post type, so staff edit them like posts.
- **Nominations and scores** have their own MySQL tables, because they are records to be filtered, joined and averaged.
- A **unique key** on (nomination, judge) means a judge can only hold one score per nomination. Saving again updates it.
- The ranking is one query using `LEFT JOIN`, `AVG` and `GROUP BY`. See `includes/database.php`.

## Security

- Nonces on every form and action
- Permission checks before anything private is shown or changed
- `$wpdb->prepare()` for values in SQL
- Input cleaned on the way in, escaped on the way out
- A honeypot field and an hourly limit against spam
- CSV cells protected against spreadsheet formulas

## Not included yet

- Tickets and payments
- Email confirmation to the person who nominates

Deleting the plugin removes its two tables. Switching it off keeps them.
