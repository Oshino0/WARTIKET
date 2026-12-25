<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Midtrans Sandbox (Guest Checkout)

Guest checkout creates a pending order and reserves the selected tickets until the payment deadline. Tickets are issued only after a Midtrans notification is verified and the transaction status and amount are confirmed through the Midtrans Status API.

1. Copy `.env.example` to `.env`, generate the Laravel key with `php artisan key:generate`, and configure the database.
2. Set `MIDTRANS_IS_PRODUCTION=false`, `MIDTRANS_MERCHANT_ID`, `MIDTRANS_CLIENT_KEY`, and `MIDTRANS_SERVER_KEY` using Midtrans Sandbox credentials.
3. Configure a public HTTPS `APP_URL`, then set the Midtrans Dashboard payment notification URL to `<public-url>/payment/midtrans/notification`.
4. Configure a real email transport and verified sender before testing ticket delivery. The example uses `MAIL_MAILER=log`; Resend can be enabled with `MAIL_MAILER=resend`, `RESEND_API_KEY`, and a verified `MAIL_FROM_ADDRESS`.
5. Run `php artisan migrate`, start the app, complete a guest checkout, and pay through the Midtrans simulator.

Use separate production credentials and set `MIDTRANS_IS_PRODUCTION=true` only after sandbox testing. Do not commit `.env` or real credentials.

## EO Withdraw Manual

The EO dashboard (`/eo/dashboard`) lets an active EO manager choose a withdrawal amount up to the available balance from that EO's eligible, paid Midtrans transactions. Payment eligibility comes from the verified payment status already stored by the Midtrans notification/Status API flow; the server checks the requested amount against the current balance, and the browser cannot supply payment IDs or an EO ID. Pending withdrawal requests are included when checking the remaining balance.

Run `php artisan migrate` to create the withdrawal request table. The maximum withdraw amount is the order's ticket subtotal minus its snapshotted platform fee and the Midtrans fee; the buyer's admin/service fee is not paid out to the EO. Each request reserves only the amount chosen while pending or approved, so an EO can withdraw the remaining balance later. An admin can approve or reject a request; after approving, the admin transfers the money manually and then marks the request as completed. Rejection releases the reserved amount.

OTS and upgrade money is collected by the EO, so it never enters the withdrawable balance. The platform fee on those sales is listed on the admin dashboard and marked paid there.

The admin reviews requests at `/admin/withdrawals`. Beneficiary name and account number are encrypted in the application database. No Midtrans Iris key is needed for this manual flow.
Any withdrawal already queued by the earlier Iris workflow is kept reserved and requires admin verification before it can be marked paid or released.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
