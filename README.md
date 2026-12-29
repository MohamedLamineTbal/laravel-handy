# Laravel Handy

Handy little tools for Laravel developers.

- [Fast Forward](#fast-forward): see your app on another day, without waiting for it.

## Install

You need PHP 8.3 or newer and Laravel 12 or 13.

```bash
composer require --dev mohamedlaminetbal/laravel-handy
```

There is nothing to set up.

## Fast Forward

Fast Forward adds a small calendar to the bottom right corner of your local site. Pick a day and your app acts as if it
is that day. Use it to check what happens when a free trial ends, an invoice is due or a booking starts.

### Use

- Click the calendar and pick a day, ahead or back. Your app jumps there right away.
- The calendar gets a yellow border while the date is changed.
- Click "Back to today" to return to the real date.

The date changes only in your browser, and it stays changed when you log out.

### It only runs on your computer

The calendar is off unless `APP_ENV` is `local`. It also ignores visitors who come from a public internet address.

This also hides it when you open your local site through a public sharing link. Some proxies don't pass on the visitor's
address, so never use `APP_ENV=local` on a live site.

### What follows the chosen date

| Follows the chosen date | Stays on the real date |
| --- | --- |
| `now()`, `today()` and Carbon | `date()`, `time()` and `new DateTime` |
| Date validation rules, such as `after:today` | `CURRENT_TIMESTAMP` and `NOW()` in the database |
| `created_at` and `updated_at` | JavaScript in the browser |
| Routes in the `web` middleware group | API routes, Artisan commands, the scheduler and queued jobs |

### Known limits

- Records you save while the date is changed keep that date.
- When you jump ahead, cached items that expire before the chosen date are gone, even after you go back to today.
- With the Redis queue, delayed jobs wait until the chosen date really comes. The database queue is not affected.
- It is tested with SQLite, the database queue and Livewire 4. MySQL, Redis and Inertia are not tested yet.

## License

[MIT](LICENSE)
