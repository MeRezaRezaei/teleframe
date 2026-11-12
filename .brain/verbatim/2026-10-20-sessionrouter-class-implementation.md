Create SessionRouter class at src/Telegram/MultiSession/SessionRouter.php

Requirements:
- Routes updates by session key: (bot_token, user_id, chat_id)
- Handles different update types:
  - Regular updates (message, edited_message, etc.)
  - Business connections (updateBotBusinessConnect, updateBotNewBusinessMessage, updateBotEditBusinessMessage, updateBotDeleteBusinessMessage)
  - Channel posts (channel_post, edited_channel_post)
  - Callback queries (callback_query)
- Creates/gets session from session store
- Session key format: "{bot_token}:{user_id}:{chat_id}" or "{bot_token}:business:{connection_id}:{user_id}"
- Uses Psr\Log\LoggerInterface
- Methods: route(Update $update): void, getSessionKey(Update $update): string

Created SessionRouter at src/Telegram/MultiSession/SessionRouter.php with supporting Session/SessionStore classes; verified autoload, phpstan, and basic routing.
