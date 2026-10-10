# Verbatim — 2026-09-24 (security directive — no real Telegram session in the client)

> Source: user request to the main agent, 2026-09-24. Spelling fixed only;
> words kept whole, order kept, nothing paraphrased.

> ok wait you cant validate it without me it needs interaction and one security
> big risk is there and its the tg session string gets into client it must not
> be like this no real telegram session should not get into client we need to
> make each of our laravel users a separate new session just like what telegram
> does but the end point is our app and therefore we know exactly what user is
> requesting and therefore we can put the middleware layers to enforce and
> respond as we need this is a new verbatim and is a fix store it and continue
> doing