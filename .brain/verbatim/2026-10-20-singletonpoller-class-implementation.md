Create SingletonPoller class at src/Telegram/MultiSession/SingletonPoller.php

Requirements:
- Singleton per bot token (exactly ONE poller per bot token)
- Implements 409 Conflict handling (detect, log, exit cleanly)
- Uses PID file locking (optional, for operator convenience)
- Has methods: getPoller(botToken), shutdown(botToken), stop()
- Accepts config: max_retries, retry_delay_ms, timeout_seconds
- Uses Psr\Log\LoggerInterface for logging
- Handles Telegram Bot API getUpdates with long polling

File structure:
src/Telegram/MultiSession/
├── SingletonPoller.php
├── SessionRouter.php
├── BinderRegistry.php
├── QueryEngine/
│   ├── Query.php
│   ├── Action.php
│   ├── Policy.php
│   └── QueryContract.php
└── ...

Done.
