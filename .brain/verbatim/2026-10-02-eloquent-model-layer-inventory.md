You are an L3 agent (a narrow enumeration task). Do EXACTLY this and nothing more. Do NOT write any file. Do NOT create models. Do NOT commit. Do NOT connect to any database. Do NOT read .env or credentials.

REPO: /home/me/Documents/projects/teleframe

TASK: Produce a factual inventory of the Eloquent model layer.

1. List every file in `src/Teleframe/Mirror/Models/`. For each file, report:
   - filename
   - the class name declared
   - the `protected $table` value if present (or 'none')
   - the model's primary key declarations (`$primaryKey`, `$keyType`, `public $incrementing`) if any are set to something non-default, otherwise 'default(single id)'
   - the count of `public function` methods and how many of them are Eloquent relations (hasOne/hasMany/belongsTo/belongsToMany/morphTo/morphMany/morphToMany) vs plain Builder accessors (methods whose body returns `$this->hasMany(...)`/`$this->belongsTo(...)` count as relations; methods that call `static::query()` or a Builder and return a raw Builder are accessors).
2. List every model class that has a `belongsTo`/`hasOne`/`hasMany` relation pointing to a class OTHER than the four entity models. Name the four entity models you identified (expected: TfUser, TfChat, TfChannel, TfMessage) and confirm which classes they are by file.
3. Report the exact set of table names (`protected $table` values) that ARE covered by a model, sorted.
4. Report whether the file `src/Teleframe/Mirror/Models/TfMessageFromId.php` exists and what its `message()` relation looks like (file:line).
5. Report any shared base class or shared trait used by these models (e.g. a common abstract model, a `HasAccount` trait, a `AccountScoped` trait). Give file:line for the base class / trait declarations and state which models use them (count).

CONSTRAINTS:
- Every shell command must be bounded: `timeout -k 5 <secs> <cmd>`, seconds sized to the real expected duration. `find` over one directory = 10s. `grep -c` over one dir = 10s. Reading a few files = 20s.
- Prefer grep/rg over reading whole large files. Only read model files you actually need.
- No network. No Telegram. No database.

RETURN (this exact structure, no prose padding):
A) `MODELS: <n>` then a table of filename | class | table | pk-style | relations | accessors
B) `ENTITY MODELS: <class> = <path>` for each of the four
C) `CROSS-ENTITY RELATIONS: <n>` with a list, or the word `NONE` if zero
D) `MODELLED TABLES (sorted, comma-separated, one line):` ... 
E) `TfMessageFromId.php: exists=yes/no` + `message() relation: <signature> at file:line`
F) `SHARED BASE/TRAIT: <name> at file:line — used by <n> models` (list the files if n<=6, else count + first 6)
G) `NOTES:` any anomaly you noticed, max 5 lines, each with file:line. Say `none` if nothing.

Every factual claim in your return MUST carry a file:line. Anything you could not verify, mark `UNVERIFIED`.

I'll inventory the Eloquent model layer with bounded commands.

218 model files. Let me gather structure efficiently.

A) `MODELS: 218`

Columns: `filename | class | $table (line) | pk-style | pubfn | relations | Builder-accessors | childKey-accessors`

| file | class | table | pk-style | pubfn | rel | acc | key |
|---|---|---|---|---|---|---|---|
| MirrorChildModel.php | MirrorChildModel | **none** | pk=account_id (MirrorChildModel.php:21) | 0 | 0 | 0 | 0 |
| TfAdminLogEvent.php | TfAdminLogEvent | tf_admin_log_events:26 | pk=id,int (inherited TfMirrorModel.php:18) | 1 | 1 | 0 | 0 |
| TfAdminLogEventAction.php | TfAdminLogEventAction | tf_admin_log_events_action:36 | pk=id:38 | 1 | 1 | 0 | 0 |
| TfAttachMenuBot.php | TfAttachMenuBot | tf_attach_menu_bots:23 | pk=bot_id:25 | 3 | 2 | 0 | 1 |
| TfAttachMenuBotIcon.php | TfAttachMenuBotIcon | tf_attach_menu_bots_icons:20 | pk=bot_id:22 | 1 | 1 | 0 | 0 |
| TfAttachMenuBotPeerType.php | TfAttachMenuBotPeerType | tf_attach_menu_bots_peer_types:19 | pk=bot_id:21 | 1 | 1 | 0 | 0 |
| TfBotApp.php | TfBotApp | tf_bot_apps:24 | pk=id,int (inherited) | 3 | 2 | 0 | 1 |
| TfBotAppDocument.php | TfBotAppDocument | tf_bot_apps_document:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfBotAppPhoto.php | TfBotAppPhoto | tf_bot_apps_photo:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfBotInfo.php | TfBotInfo | tf_bot_infos:26 | pk=id:28 | 10 | 9 | 0 | 1 |
| TfBotInfoAppSettings.php | TfBotInfoAppSettings | tf_bot_infos_app_settings:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfBotInfoCommand.php | TfBotInfoCommand | tf_bot_infos_commands:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfBotInfoDescription.php | TfBotInfoDescription | tf_bot_infos_description:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfBotInfoDescriptionDocument.php | TfBotInfoDescriptionDocument | tf_bot_infos_description_document:18 | pk=id:20 | 1 | 1 | 0 | 0 |
| TfBotInfoDescriptionPhoto.php | TfBotInfoDescriptionPhoto | tf_bot_infos_description_photo:18 | pk=id:20 | 1 | 1 | 0 | 0 |
| TfBotInfoMenuButton.php | TfBotInfoMenuButton | tf_bot_infos_menu_button:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfBotInfoPrivacyPolicyUrl.php | TfBotInfoPrivacyPolicyUrl | tf_bot_infos_privacy_policy_url:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfBotInfoUserId.php | TfBotInfoUserId | tf_bot_infos_user_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfBotInfoVerifierSettings.php | TfBotInfoVerifierSettings | tf_bot_infos_verifier_settings:18 | pk=id:20 | 1 | 1 | 0 | 0 |
| TfBotInlineResult.php | TfBotInlineResult | tf_bot_inline_results:25 | pk=id,keyType=string:27 | 7 | 6 | 0 | 1 |
| TfBotInlineResultContent.php | TfBotInlineResultContent | tf_bot_inline_results_content:19 | pk=id:21,keyType=string:23 | 1 | 1 | 0 | 0 |
| TfBotInlineResultDescription.php | TfBotInlineResultDescription | tf_bot_inline_results_description:15 | pk=id:17,keyType=string:19 | 1 | 1 | 0 | 0 |
| TfBotInlineResultSendMessage.php | TfBotInlineResultSendMessage | tf_bot_inline_results_send_message:20 | pk=id:22,keyType=string:24 | 1 | 1 | 0 | 0 |
| TfBotInlineResultThumb.php | TfBotInlineResultThumb | tf_bot_inline_results_thumb:19 | pk=id:21,keyType=string:23 | 1 | 1 | 0 | 0 |
| TfBotInlineResultTitle.php | TfBotInlineResultTitle | tf_bot_inline_results_title:15 | pk=id:17,keyType=string:19 | 1 | 1 | 0 | 0 |
| TfBotInlineResultUrl.php | TfBotInlineResultUrl | tf_bot_inline_results_url:15 | pk=id:17,keyType=string:19 | 1 | 1 | 0 | 0 |
| TfBusinessChatLink.php | TfBusinessChatLink | tf_business_chat_links:29 | pk=link:31,keyType=string:33 | 3 | 2 | 0 | 1 |
| TfBusinessChatLinkEntity.php | TfBusinessChatLinkEntity | tf_business_chat_links_entities:19 | pk=link:21,keyType=string:23 | 1 | 1 | 0 | 0 |
| TfBusinessChatLinkTitle.php | TfBusinessChatLinkTitle | tf_business_chat_links_title:15 | pk=link:17,keyType=string:19 | 1 | 1 | 0 | 0 |
| TfChannel.php | TfChannel | tf_channels:65 | pk=id,int (inherited) | 19 | 18 | 0 | 1 |
| TfChannelParticipant.php | TfChannelParticipant | tf_channel_participants:31 | pk=account_id:33 | 7 | 0 | 6 | 1 |
| TfChannelParticipantInviter.php | TfChannelParticipantInviter | tf_channel_participants_inviter:17 | pk=account_id (inherited MirrorChildModel.php:21) | 0 | 0 | 0 | 0 |
| TfChannelParticipantKickedBy.php | TfChannelParticipantKickedBy | tf_channel_participants_kicked_by:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelParticipantPeer.php | TfChannelParticipantPeer | tf_channel_participants_peer:18 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelParticipantPromotedBy.php | TfChannelParticipantPromotedBy | tf_channel_participants_promoted_by:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelParticipantRank.php | TfChannelParticipantRank | tf_channel_participants_rank:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelParticipantSubscriptionUntilDate.php | TfChannelParticipantSubscriptionUntilDate | tf_channel_participants_subscription_until_date:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelUpdate.php | TfChannelUpdate | tf_channel_updates:26 | pk=account_id:28 | 4 | 0 | 3 | 1 |
| TfChannelUpdateDialog.php | TfChannelUpdateDialog | tf_channel_updates_dialog:19 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelUpdatePts.php | TfChannelUpdatePts | tf_channel_updates_pts:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelUpdateTimeout.php | TfChannelUpdateTimeout | tf_channel_updates_timeout:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfChannelsAdminRights.php | TfChannelsAdminRights | tf_channels_admin_rights:42 | pk=id:44 | 2 | 1 | 0 | 1 |
| TfChannelsBannedRights.php | TfChannelsBannedRights | tf_channels_banned_rights:48 | pk=id:50 | 2 | 1 | 0 | 1 |
| TfChannelsBotVerificationIcon.php | TfChannelsBotVerificationIcon | tf_channels_bot_verification_icon:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfChannelsColor.php | TfChannelsColor | tf_channels_color:30 | pk=id:32 | 2 | 1 | 0 | 1 |
| TfChannelsDefaultBannedRights.php | TfChannelsDefaultBannedRights | tf_channels_default_banned_rights:48 | pk=id:50 | 2 | 1 | 0 | 1 |
| TfChannelsEmojiStatus.php | TfChannelsEmojiStatus | tf_channels_emoji_status:36 | pk=id:38 | 2 | 1 | 0 | 1 |
| TfChannelsLevel.php | TfChannelsLevel | tf_channels_level:22 | pk=id:24 | 2 | 1 | 0 | 1 |
| TfChannelsLinkedMonoforumId.php | TfChannelsLinkedMonoforumId | tf_channels_linked_monoforum_id:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfChannelsParticipantsCount.php | TfChannelsParticipantsCount | tf_channels_participants_count:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfChannelsPhoto.php | TfChannelsPhoto | tf_channels_photo:29 | pk=id:31 | 2 | 1 | 0 | 1 |
| TfChannelsProfileColor.php | TfChannelsProfileColor | tf_channels_profile_color:31 | pk=id:33 | 2 | 1 | 0 | 1 |
| TfChannelsRestrictionReason.php | TfChannelsRestrictionReason | tf_channels_restriction_reason:27 | pk=id:29 | 2 | 1 | 0 | 1 |
| TfChannelsSendPaidMessagesStars.php | TfChannelsSendPaidMessagesStars | tf_channels_send_paid_messages_stars:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfChannelsStoriesMaxId.php | TfChannelsStoriesMaxId | tf_channels_stories_max_id:26 | pk=id:28 | 2 | 1 | 0 | 1 |
| TfChannelsSubscriptionUntilDate.php | TfChannelsSubscriptionUntilDate | tf_channels_subscription_until_date:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfChannelsUntilDate.php | TfChannelsUntilDate | tf_channels_until_date:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfChannelsUsername.php | TfChannelsUsername | tf_channels_username:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfChannelsUsernames.php | TfChannelsUsernames | tf_channels_usernames:28 | pk=id:30 | 2 | 1 | 0 | 1 |
| TfChat.php | TfChat | tf_chats:39 | pk=id,int (inherited) | 5 | 4 | 0 | 1 |
| TfChatsAdminRights.php | TfChatsAdminRights | tf_chats_admin_rights:41 | pk=id:43 | 2 | 1 | 0 | 1 |
| TfChatsDefaultBannedRights.php | TfChatsDefaultBannedRights | tf_chats_default_banned_rights:48 | pk=id:50 | 2 | 1 | 0 | 1 |
| TfChatsMigratedTo.php | TfChatsMigratedTo | tf_chats_migrated_to:31 | pk=id:33 | 2 | 1 | 0 | 1 |
| TfChatsPhoto.php | TfChatsPhoto | tf_chats_photo:29 | pk=id:31 | 2 | 1 | 0 | 1 |
| TfDialog.php | TfDialog | tf_dialogs:52 | pk=account_id:54 | 7 | 0 | 6 | 1 |
| TfDialogsDraft.php | TfDialogsDraft | tf_dialogs_draft:31 | pk=account_id:33 | 2 | 0 | 1 | 1 |
| TfDialogsFolder.php | TfDialogsFolder | tf_dialogs_folder:29 | pk=account_id:31 | 2 | 0 | 1 | 1 |
| TfDialogsFolderId.php | TfDialogsFolderId | tf_dialogs_folder_id:23 | pk=account_id:25 | 2 | 0 | 1 | 1 |
| TfDialogsNotifySettings.php | TfDialogsNotifySettings | tf_dialogs_notify_settings:31 | pk=account_id:33 | 2 | 0 | 1 | 1 |
| TfDialogsPts.php | TfDialogsPts | tf_dialogs_pts:22 | pk=account_id:24 | 2 | 0 | 1 | 1 |
| TfDialogsTtlPeriod.php | TfDialogsTtlPeriod | tf_dialogs_ttl_period:23 | pk=account_id:25 | 2 | 0 | 1 | 1 |
| TfDocument.php | TfDocument | tf_documents:15 | pk=id,int (inherited) | 3 | 3 | 0 | 0 |
| TfDocumentAttribute.php | TfDocumentAttribute | tf_documents_attributes:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfDocumentThumb.php | TfDocumentThumb | tf_documents_thumbs:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfDocumentVideoThumb.php | TfDocumentVideoThumb | tf_documents_video_thumbs:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfEncryptedChat.php | TfEncryptedChat | tf_encrypted_chats:26 | pk=id,int (inherited) | 0 | 0 | 0 | 0 |
| TfFolder.php | TfFolder | tf_folders:26 | pk=id,int (inherited) | 1 | 1 | 0 | 0 |
| TfFolderPhoto.php | TfFolderPhoto | tf_folders_photo:28 | pk=id:30 | 1 | 1 | 0 | 0 |
| TfGroupCall.php | TfGroupCall | tf_group_calls:24 | pk=id,int (inherited) | 0 | 0 | 0 | 0 |
| TfMessage.php | TfMessage | tf_messages:31 | pk=id,int (inherited) | 13 | 13 | 0 | 0 |
| TfMessageAction.php | TfMessageAction | tf_messages_service_action:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfMessageEntity.php | TfMessageEntity | tf_messages_entities:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfMessageFactCheck.php | TfMessageFactCheck | tf_messages_factcheck:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageForwards.php | TfMessageForwards | tf_messages_forwards:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageFromId.php | TfMessageFromId | tf_messages_from_id:30 | pk=id:32 | 1 | 1 | 0 | 0 |
| TfMessageFwdFrom.php | TfMessageFwdFrom | tf_messages_fwd_from:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageMedia.php | TfMessageMedia | tf_messages_media:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfMessageReactions.php | TfMessageReactions | tf_messages_reactions:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageReplies.php | TfMessageReplies | tf_messages_replies:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageReplyMarkup.php | TfMessageReplyMarkup | tf_messages_reply_markup:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageReplyTo.php | TfMessageReplyTo | tf_messages_reply_to:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageSavedPeerId.php | TfMessageSavedPeerId | tf_messages_saved_peer_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageService.php | TfMessageService | tf_messages_service:28 | pk=id,int (inherited) | 5 | 5 | 0 | 0 |
| TfMessageServiceFromId.php | TfMessageServiceFromId | tf_messages_service_from_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageServiceReactions.php | TfMessageServiceReactions | tf_messages_service_reactions:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageServiceReplyTo.php | TfMessageServiceReplyTo | tf_messages_service_reply_to:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageServiceTtlPeriod.php | TfMessageServiceTtlPeriod | tf_messages_service_ttl_period:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageSuggestedPost.php | TfMessageSuggestedPost | tf_messages_suggested_post:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfMessageViews.php | TfMessageViews | tf_messages_views:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfPhoneCall.php | TfPhoneCall | tf_phone_calls:28 | pk=id,int (inherited) | 2 | 2 | 0 | 0 |
| TfPhoneCallProtocol.php | TfPhoneCallProtocol | tf_phone_calls_protocol:27 | pk=id:29 | 1 | 1 | 0 | 0 |
| TfPhoneCallReceiveDate.php | TfPhoneCallReceiveDate | tf_phone_calls_receive_date:22 | pk=id:24 | 1 | 1 | 0 | 0 |
| TfPhoto.php | TfPhoto | tf_photos:15 | pk=id,int (inherited) | 2 | 2 | 0 | 0 |
| TfPhotoSize.php | TfPhotoSize | tf_photos_sizes:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfPhotoVideoSize.php | TfPhotoVideoSize | tf_photos_video_sizes:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfQuickReply.php | TfQuickReply | tf_quick_replies:24 | pk=account_id:26 | 0 | 0 | 0 | 0 |
| TfSavedDialog.php | TfSavedDialog | tf_saved_dialogs:26 | pk=account_id:28 | 0 | 0 | 0 | 0 |
| TfSavedStarGift.php | TfSavedStarGift | tf_saved_star_gifts:27 | pk=id,int (inherited) | 17 | 16 | 0 | 1 |
| TfSavedStarGiftCanCraftAt.php | TfSavedStarGiftCanCraftAt | tf_saved_star_gifts_can_craft_at:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftCanExportAt.php | TfSavedStarGiftCanExportAt | tf_saved_star_gifts_can_export_at:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftCanResellAt.php | TfSavedStarGiftCanResellAt | tf_saved_star_gifts_can_resell_at:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftCanTransferAt.php | TfSavedStarGiftCanTransferAt | tf_saved_star_gifts_can_transfer_at:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftCollectionId.php | TfSavedStarGiftCollectionId | tf_saved_star_gifts_collection_id:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftConvertStars.php | TfSavedStarGiftConvertStars | tf_saved_star_gifts_convert_stars:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftDropOriginalDetailsStars.php | TfSavedStarGiftDropOriginalDetailsStars | tf_saved_star_gifts_drop_original_details_stars:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftFromId.php | TfSavedStarGiftFromId | tf_saved_star_gifts_from_id:18 | pk=id:20 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftGift.php | TfSavedStarGiftGift | tf_saved_star_gifts_gift:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftGiftNum.php | TfSavedStarGiftGiftNum | tf_saved_star_gifts_gift_num:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftMessage.php | TfSavedStarGiftMessage | tf_saved_star_gifts_message:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftMsgId.php | TfSavedStarGiftMsgId | tf_saved_star_gifts_msg_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftPrepaidUpgradeHash.php | TfSavedStarGiftPrepaidUpgradeHash | tf_saved_star_gifts_prepaid_upgrade_hash:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftSavedId.php | TfSavedStarGiftSavedId | tf_saved_star_gifts_saved_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftTransferStars.php | TfSavedStarGiftTransferStars | tf_saved_star_gifts_transfer_stars:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfSavedStarGiftUpgradeStars.php | TfSavedStarGiftUpgradeStars | tf_saved_star_gifts_upgrade_stars:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsSubscription.php | TfStarsSubscription | tf_stars_subscriptions:26 | pk=id,keyType=string:28 | 6 | 5 | 0 | 1 |
| TfStarsSubscriptionChatInviteHash.php | TfStarsSubscriptionChatInviteHash | tf_stars_subscriptions_chat_invite_hash:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsSubscriptionInvoiceSlug.php | TfStarsSubscriptionInvoiceSlug | tf_stars_subscriptions_invoice_slug:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsSubscriptionPhoto.php | TfStarsSubscriptionPhoto | tf_stars_subscriptions_photo:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfStarsSubscriptionPricing.php | TfStarsSubscriptionPricing | tf_stars_subscriptions_pricing:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfStarsSubscriptionTitle.php | TfStarsSubscriptionTitle | tf_stars_subscriptions_title:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransaction.php | TfStarsTransaction | tf_stars_transactions:27 | pk=id,keyType=string:29 | 22 | 21 | 0 | 1 |
| TfStarsTransactionAdsProceedsFromDate.php | TfStarsTransactionAdsProceedsFromDate | tf_stars_transactions_ads_proceeds_from_date:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionAdsProceedsToDate.php | TfStarsTransactionAdsProceedsToDate | tf_stars_transactions_ads_proceeds_to_date:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionAmount.php | TfStarsTransactionAmount | tf_stars_transactions_amount:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfStarsTransactionBotPayload.php | TfStarsTransactionBotPayload | tf_stars_transactions_bot_payload:18 | pk=id:20 | 1 | 1 | 0 | 0 |
| TfStarsTransactionDescription.php | TfStarsTransactionDescription | tf_stars_transactions_description:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionExtendedMedia.php | TfStarsTransactionExtendedMedia | tf_stars_transactions_extended_media:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfStarsTransactionFloodskipNumber.php | TfStarsTransactionFloodskipNumber | tf_stars_transactions_floodskip_number:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionGiveawayPostId.php | TfStarsTransactionGiveawayPostId | tf_stars_transactions_giveaway_post_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionMsgId.php | TfStarsTransactionMsgId | tf_stars_transactions_msg_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionPaidMessages.php | TfStarsTransactionPaidMessages | tf_stars_transactions_paid_messages:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionPeer.php | TfStarsTransactionPeer | tf_stars_transactions_peer:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfStarsTransactionPhoto.php | TfStarsTransactionPhoto | tf_stars_transactions_photo:19 | pk=id:21 | 1 | 1 | 0 | 0 |
| TfStarsTransactionPremiumGiftMonths.php | TfStarsTransactionPremiumGiftMonths | tf_stars_transactions_premium_gift_months:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionStargift.php | TfStarsTransactionStargift | tf_stars_transactions_stargift:20 | pk=id:22 | 1 | 1 | 0 | 0 |
| TfStarsTransactionStarrefAmount.php | TfStarsTransactionStarrefAmount | tf_stars_transactions_starref_amount:18 | pk=id:20 | 1 | 1 | 0 | 0 |
| TfStarsTransactionStarrefCommissionPermille.php | TfStarsTransactionStarrefCommissionPermille | tf_stars_transactions_starref_commission_permille:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionStarrefPeer.php | TfStarsTransactionStarrefPeer | tf_stars_transactions_starref_peer:18 | pk=id:20 | 1 | 1 | 0 | 0 |
| TfStarsTransactionSubscriptionPeriod.php | TfStarsTransactionSubscriptionPeriod | tf_stars_transactions_subscription_period:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionTitle.php | TfStarsTransactionTitle | tf_stars_transactions_title:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionTransactionDate.php | TfStarsTransactionTransactionDate | tf_stars_transactions_transaction_date:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStarsTransactionTransactionUrl.php | TfStarsTransactionTransactionUrl | tf_stars_transactions_transaction_url:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStickerSet.php | TfStickerSet | tf_sticker_sets:16 | pk=id,int (inherited) | 5 | 5 | 0 | 0 |
| TfStickerSetInstalledDate.php | TfStickerSetInstalledDate | tf_sticker_sets_installed_date:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStickerSetThumb.php | TfStickerSetThumb | tf_sticker_sets_thumbs:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStickerSetThumbDcId.php | TfStickerSetThumbDcId | tf_sticker_sets_thumb_dc_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStickerSetThumbDocumentId.php | TfStickerSetThumbDocumentId | tf_sticker_sets_thumb_document_id:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfStickerSetThumbVersion.php | TfStickerSetThumbVersion | tf_sticker_sets_thumb_version:15 | pk=id:17 | 1 | 1 | 0 | 0 |
| TfTheme.php | TfTheme | tf_themes:29 | pk=id,int (inherited) | 4 | 4 | 0 | 0 |
| TfThemeDocument.php | TfThemeDocument | tf_themes_document:24 | pk=id:26 | 1 | 1 | 0 | 0 |
| TfThemeEmoticon.php | TfThemeEmoticon | tf_themes_emoticon:22 | pk=id:24 | 1 | 1 | 0 | 0 |
| TfThemeInstallsCount.php | TfThemeInstallsCount | tf_themes_installs_count:22 | pk=id:24 | 1 | 1 | 0 | 0 |
| TfThemeSetting.php | TfThemeSetting | tf_themes_settings:27 | pk=id:29 | 1 | 1 | 0 | 0 |
| TfTodoItem.php | TfTodoItem | tf_todo_items:22 | pk=id,int (inherited) | 1 | 1 | 0 | 0 |
| TfTodoItemTitle.php | TfTodoItemTitle | tf_todo_items_title:23 | pk=id:25 | 1 | 1 | 0 | 0 |
| TfTodoList.php | TfTodoList | tf_todo_lists:27 | pk=account_id:29 | 3 | 0 | 2 | 1 |
| TfTodoListList.php | TfTodoListList | tf_todo_lists_list:21 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfTodoListTitle.php | TfTodoListTitle | tf_todo_lists_title:18 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdate.php | TfUpdate | tf_updates:28 | pk=account_id:32 | 18 | 0 | 17 | 1 |
| TfUpdateAction.php | TfUpdateAction | tf_updates_action:21 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateChannel.php | TfUpdateChannel | tf_updates_channel:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateChat.php | TfUpdateChat | tf_updates_chat:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateDate.php | TfUpdateDate | tf_updates_date:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateDifference.php | TfUpdateDifference | tf_update_differences:25 | pk=account_id:27 | 5 | 0 | 4 | 1 |
| TfUpdateDifferenceDate.php | TfUpdateDifferenceDate | tf_update_differences_date:16 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateDifferencePts.php | TfUpdateDifferencePts | tf_update_differences_pts:16 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateDifferenceSeq.php | TfUpdateDifferenceSeq | tf_update_differences_seq:16 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateDifferenceState.php | TfUpdateDifferenceState | tf_update_differences_state:20 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateFolderId.php | TfUpdateFolderId | tf_updates_folder_id:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateFrom.php | TfUpdateFrom | tf_updates_from:18 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateMaxId.php | TfUpdateMaxId | tf_updates_max_id:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateMessage.php | TfUpdateMessage | tf_updates_message:19 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateMessages.php | TfUpdateMessages | tf_updates_messages:18 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdatePeer.php | TfUpdatePeer | tf_updates_peer:18 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdatePts.php | TfUpdatePts | tf_updates_pts:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdatePtsCount.php | TfUpdatePtsCount | tf_updates_pts_count:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateQts.php | TfUpdateQts | tf_updates_qts:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateRouting.php | TfUpdateRouting | tf_update_routing:28 | pk=account_id:30 | 4 | 0 | 3 | 1 |
| TfUpdateRoutingAck.php | TfUpdateRoutingAck | tf_update_routing_ack:18 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateRoutingDate.php | TfUpdateRoutingDate | tf_update_routing_date:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateRoutingSeqStart.php | TfUpdateRoutingSeqStart | tf_update_routing_seq_start:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateState.php | TfUpdateState | tf_update_state:27 | pk=account_id:29 | 0 | 0 | 0 | 0 |
| TfUpdateStatus.php | TfUpdateStatus | tf_updates_status:20 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateStillUnreadCount.php | TfUpdateStillUnreadCount | tf_updates_still_unread_count:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateTopMsgId.php | TfUpdateTopMsgId | tf_updates_top_msg_id:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUpdateUser.php | TfUpdateUser | tf_updates_user:17 | pk=account_id (inherited) | 0 | 0 | 0 | 0 |
| TfUser.php | TfUser | tf_users:60 | pk=id,int (inherited) | 20 | 19 | 0 | 1 |
| TfUsersAccessHash.php | TfUsersAccessHash | tf_users_access_hash:22 | pk=id:24 | 2 | 1 | 0 | 1 |
| TfUsersBotActiveUsers.php | TfUsersBotActiveUsers | tf_users_bot_active_users:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfUsersBotInfoVersion.php | TfUsersBotInfoVersion | tf_users_bot_info_version:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfUsersBotInlinePlaceholder.php | TfUsersBotInlinePlaceholder | tf_users_bot_inline_placeholder:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfUsersBotVerificationIcon.php | TfUsersBotVerificationIcon | tf_users_bot_verification_icon:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfUsersColor.php | TfUsersColor | tf_users_color:30 | pk=id:32 | 2 | 1 | 0 | 1 |
| TfUsersEmojiStatus.php | TfUsersEmojiStatus | tf_users_emoji_status:35 | pk=id:37 | 2 | 1 | 0 | 1 |
| TfUsersFirstName.php | TfUsersFirstName | tf_users_first_name:22 | pk=id:24 | 2 | 1 | 0 | 1 |
| TfUsersLangCode.php | TfUsersLangCode | tf_users_lang_code:22 | pk=id:24 | 2 | 1 | 0 | 1 |
| TfUsersLastName.php | TfUsersLastName | tf_users_last_name:22 | pk=id:24 | 2 | 1 | 0 | 1 |
| TfUsersPhone.php | TfUsersPhone | tf_users_phone:22 | pk=id:24 | 2 | 1 | 0 | 1 |
| TfUsersPhoto.php | TfUsersPhoto | tf_users_photo:29 | pk=id:31 | 2 | 1 | 0 | 1 |
| TfUsersProfileColor.php | TfUsersProfileColor | tf_users_profile_color:31 | pk=id:33 | 2 | 1 | 0 | 1 |
| TfUsersRestrictionReason.php | TfUsersRestrictionReason | tf_users_restriction_reason:27 | pk=id:29 | 2 | 1 | 0 | 1 |
| TfUsersSendPaidMessagesStars.php | TfUsersSendPaidMessagesStars | tf_users_send_paid_messages_stars:23 | pk=id:25 | 2 | 1 | 0 | 1 |
| TfUsersStatus.php | TfUsersStatus | tf_users_status:28 | pk=id:30 | 2 | 1 | 0 | 1 |
| TfUsersStoriesMaxId.php | TfUsersStoriesMaxId | tf_users_stories_max_id:25 | pk=id:27 | 2 | 1 | 0 | 1 |
| TfUsersUsername.php | TfUsersUsername | tf_users_username:22 | pk=id:24 | 2 | 1 | 0 | 1 |
| TfUsersUsernames.php | TfUsersUsernames | tf_users_usernames:28 | pk=id:30 | 2 | 1 | 0 | 1 |
| TfWebPage.php | TfWebPage | tf_web_pages:15 | pk=id,int (inherited) | 1 | 1 | 0 | 0 |
| TfWebPageUrl.php | TfWebPageUrl | tf_web_pages_url:15 | pk=id:17 | 1 | 1 | 0 | 0 |

Totals: 396 `public function` = 284 relations (142 `belongsTo`, 124 `hasOne`, 18 `hasMany`; zero `belongsToMany`/`morph*`) + 47 Builder accessors + 65 `childKey(): array` accessors. Zero private/`Model::` relation calls outside these forms.

B) `ENTITY MODELS:`
- `TfUser` = `src/Teleframe/Mirror/Models/TfUser.php` (class decl :56, `$table='tf_users'` :60) — extends `TfMirrorModel`
- `TfChat` = `src/Teleframe/Mirror/Models/TfChat.php` (class decl :35, `$table='tf_chats'` :39) — extends `TfMirrorModel`
- `TfChannel` = `src/Teleframe/Mirror/Models/TfChannel.php` (class decl :61, `$table='tf_channels'` :65) — extends `TfMirrorModel`
- `TfMessage` = `src/Teleframe/Mirror/Models/TfMessage.php` (class decl :27, `$table='tf_messages'` :31) — extends `TfMirrorModel`

Confirmed. 54 `belongsTo` relations target them (18→TfChannel, 19→TfUser, 13→TfMessage, 4→TfChat), all from child models, all with foreign key `'id'` → local key `'id'`.

C) `CROSS-ENTITY RELATIONS: 110 model classes` (230 relation sites; every one is a parent↔its-own-child pairing, no model relates to another model's *parent* across domains)

Parents declaring relations toward non-entity classes (23 files):
- `TfAdminLogEvent.php` → hasOne(TfAdminLogEventAction)@38
- `TfAttachMenuBot.php` → hasMany(TfAttachMenuBotIcon)@43, hasMany(TfAttachMenuBotPeerType)@49
- `TfBotApp.php` → hasOne(TfBotAppPhoto)@37, hasOne(TfBotAppDocument)@42
- `TfBotInfo.php` → 9 relations @40,45,50,55,61,66,71,76,81
- `TfBotInlineResult.php` → 6 relations @37,42,47,52,57,62
- `TfBusinessChatLink.php` → hasMany(TfBusinessChatLinkEntity)@45, hasOne(TfBusinessChatLinkTitle)@50
- `TfChannel.php` → 18 relations @117,122,127,132,137,142,147,152,157,162,167,172,177,182,187,192,197,202
- `TfChat.php` → hasOne(TfChatsPhoto)@70, (TfChatsMigratedTo)@75, (TfChatsAdminRights)@80, (TfChatsDefaultBannedRights)@85
- `TfDocument.php` → hasMany×3 @29,34,39
- `TfFolder.php` → hasOne(TfFolderPhoto)@39
- `TfMessage.php` → 13 relations @60,65,70,75,80,85,90,95,100,105,110,115,120
- `TfMessageService.php` → hasOne(TfMessageServiceFromId)@49, (TfMessageServiceReplyTo)@54, (TfMessageAction)@59, (TfMessageServiceReactions)@64, (TfMessageServiceTtlPeriod)@69
- `TfPhoneCall.php` → hasOne×2 @43,48
- `TfPhoto.php` → hasMany(TfPhotoSize)@29, hasMany(TfPhotoVideoSize)@34
- `TfSavedStarGift.php` → 16 relations @45,50,55,60,65,70,75,80,85,90,95,101,106,111,116,121
- `TfStarsSubscription.php` → 5 relations @45,50,55,60,65
- `TfStarsTransaction.php` → 21 relations @54,59,64,69,74,79,84,89,94,100,105,110,115,120,125,130,135,140,145,150,155
- `TfStickerSet.php` → hasMany(TfStickerSetThumb)@36 + hasOne×4 @41,46,51,56
- `TfTheme.php` → hasOne(TfThemeDocument)@43, hasMany(TfThemeSetting)@48, hasOne(TfThemeEmoticon)@53, hasOne(TfThemeInstallsCount)@58
- `TfTodoItem.php` → hasOne(TfTodoItemTitle)@32
- `TfUser.php` → 19 relations @112,117,122,127,132,137,142,147,152,157,162,167,172,177,182,187,192,197,202
- `TfWebPage.php` → hasOne(TfWebPageUrl)@26

Children declaring the reverse `belongsTo` (87 files, all `->belongsTo(Parent::class, <fk>, <lk>)`):
TfAdminLogEventAction.php:52, TfAttachMenuBotIcon.php:32, TfAttachMenuBotPeerType.php:31, TfBotAppDocument.php:34, TfBotAppPhoto.php:34, TfBotInfoAppSettings.php:34, TfBotInfoCommand.php:31, TfBotInfoDescription.php:25, TfBotInfoDescriptionDocument.php:33, TfBotInfoDescriptionPhoto.php:33, TfBotInfoMenuButton.php:29, TfBotInfoPrivacyPolicyUrl.php:25, TfBotInfoUserId.php:27, TfBotInfoVerifierSettings.php:31, TfBotInlineResultContent.php:34, TfBotInlineResultDescription.php:27, TfBotInlineResultSendMessage.php:45, TfBotInlineResultThumb.php:34, TfBotInlineResultTitle.php:27, TfBotInlineResultUrl.php:27, TfBusinessChatLinkEntity.php:45, TfBusinessChatLinkTitle.php:27, TfDocumentAttribute.php:40, TfDocumentThumb.php:31, TfDocumentVideoThumb.php:34, TfFolderPhoto.php:43, TfMessageAction.php:113, TfMessageServiceFromId.php:30, TfMessageServiceReactions.php:31, TfMessageServiceReplyTo.php:41, TfMessageServiceTtlPeriod.php:29, TfPhoneCallProtocol.php:43, TfPhoneCallReceiveDate.php:35, TfPhotoSize.php:31, TfPhotoVideoSize.php:34, TfSavedStarGiftCanCraftAt.php:27, TfSavedStarGiftCanExportAt.php:27, TfSavedStarGiftCanResellAt.php:27, TfSavedStarGiftCanTransferAt.php:27, TfSavedStarGiftCollectionId.php:32, TfSavedStarGiftConvertStars.php:27, TfSavedStarGiftDropOriginalDetailsStars.php:27, TfSavedStarGiftFromId.php:31, TfSavedStarGiftGift.php:68, TfSavedStarGiftGiftNum.php:27, TfSavedStarGiftMessage.php:29, TfSavedStarGiftMsgId.php:27, TfSavedStarGiftPrepaidUpgradeHash.php:25, TfSavedStarGiftSavedId.php:27, TfSavedStarGiftTransferStars.php:27, TfSavedStarGiftUpgradeStars.php:27, TfStarsSubscriptionChatInviteHash.php:25, TfStarsSubscriptionInvoiceSlug.php:25, TfStarsSubscriptionPhoto.php:32, TfStarsSubscriptionPricing.php:32, TfStarsSubscriptionTitle.php:25, TfStarsTransactionAdsProceedsFromDate.php:27, TfStarsTransactionAdsProceedsToDate.php:27, TfStarsTransactionAmount.php:32, TfStarsTransactionBotPayload.php:28, TfStarsTransactionDescription.php:25, TfStarsTransactionExtendedMedia.php:69, TfStarsTransactionFloodskipNumber.php:27, TfStarsTransactionGiveawayPostId.php:27, TfStarsTransactionMsgId.php:27, TfStarsTransactionPaidMessages.php:27, TfStarsTransactionPeer.php:32, TfStarsTransactionPhoto.php:32, TfStarsTransactionPremiumGiftMonths.php:27, TfStarsTransactionStargift.php:69, TfStarsTransactionStarrefAmount.php:31, TfStarsTransactionStarrefCommissionPermille.php:27, TfStarsTransactionStarrefPeer.php:31, TfStarsTransactionSubscriptionPeriod.php:27, TfStarsTransactionTitle.php:25, TfStarsTransactionTransactionDate.php:27, TfStarsTransactionTransactionUrl.php:25, TfStickerSetInstalledDate.php:28, TfStickerSetThumb.php:31, TfStickerSetThumbDcId.php:28, TfStickerSetThumbDocumentId.php:28, TfStickerSetThumbVersion.php:28, TfThemeDocument.php:37, TfThemeEmoticon.php:34, TfThemeInstallsCount.php:35, TfThemeSetting.php:43, TfTodoItemTitle.php:35, TfWebPageUrl.php:27

D) `MODELLED TABLES (sorted, comma-separated, one line):` 217 unique (218 files − `MirrorChildModel.php`, the only file with no `$table`):
tf_admin_log_events, tf_admin_log_events_action, tf_attach_menu_bots, tf_attach_menu_bots_icons, tf_attach_menu_bots_peer_types, tf_bot_apps, tf_bot_apps_document, tf_bot_apps_photo, tf_bot_infos, tf_bot_infos_app_settings, tf_bot_infos_commands, tf_bot_infos_description, tf_bot_infos_description_document, tf_bot_infos_description_photo, tf_bot_infos_menu_button, tf_bot_infos_privacy_policy_url, tf_bot_infos_user_id, tf_bot_infos_verifier_settings, tf_bot_inline_results, tf_bot_inline_results_content, tf_bot_inline_results_description, tf_bot_inline_results_send_message, tf_bot_inline_results_thumb, tf_bot_inline_results_title, tf_bot_inline_results_url, tf_business_chat_links, tf_business_chat_links_entities, tf_business_chat_links_title, tf_channel_participants, tf_channel_participants_inviter, tf_channel_participants_kicked_by, tf_channel_participants_peer, tf_channel_participants_promoted_by, tf_channel_participants_rank, tf_channel_participants_subscription_until_date, tf_channels, tf_channels_admin_rights, tf_channels_banned_rights, tf_channels_bot_verification_icon, tf_channels_color, tf_channels_default_banned_rights, tf_channels_emoji_status, tf_channels_level, tf_channels_linked_monoforum_id, tf_channels_participants_count, tf_channels_photo, tf_channels_profile_color, tf_channels_restriction_reason, tf_channels_send_paid_messages_stars, tf_channels_stories_max_id, tf_channels_subscription_until_date, tf_channels_until_date, tf_channels_username, tf_channels_usernames, tf_channel_updates, tf_channel_updates_dialog, tf_channel_updates_pts, tf_channel_updates_timeout, tf_chats, tf_chats_admin_rights, tf_chats_default_banned_rights, tf_chats_migrated_to, tf_chats_photo, tf_dialogs, tf_dialogs_draft, tf_dialogs_folder, tf_dialogs_folder_id, tf_dialogs_notify_settings, tf_dialogs_pts, tf_dialogs_ttl_period, tf_documents, tf_documents_attributes, tf_documents_thumbs, tf_documents_video_thumbs, tf_encrypted_chats, tf_folders, tf_folders_photo, tf_group_calls, tf_messages, tf_messages_entities, tf_messages_factcheck, tf_messages_forwards, tf_messages_from_id, tf_messages_fwd_from, tf_messages_media, tf_messages_reactions, tf_messages_replies, tf_messages_reply_markup, tf_messages_reply_to, tf_messages_saved_peer_id, tf_messages_service, tf_messages_service_action, tf_messages_service_from_id, tf_messages_service_reactions, tf_messages_service_reply_to, tf_messages_service_ttl_period, tf_messages_suggested_post, tf_messages_views, tf_phone_calls, tf_phone_calls_protocol, tf_phone_calls_receive_date, tf_photos, tf_photos_sizes, tf_photos_video_sizes, tf_quick_replies, tf_saved_dialogs, tf_saved_star_gifts, tf_saved_star_gifts_can_craft_at, tf_saved_star_gifts_can_export_at, tf_saved_star_gifts_can_resell_at, tf_saved_star_gifts_can_transfer_at, tf_saved_star_gifts_collection_id, tf_saved_star_gifts_convert_stars, tf_saved_star_gifts_drop_original_details_stars, tf_saved_star_gifts_from_id, tf_saved_star_gifts_gift, tf_saved_star_gifts_gift_num, tf_saved_star_gifts_message, tf_saved_star_gifts_msg_id, tf_saved_star_gifts_prepaid_upgrade_hash, tf_saved_star_gifts_saved_id, tf_saved_star_gifts_transfer_stars, tf_saved_star_gifts_upgrade_stars, tf_stars_subscriptions, tf_stars_subscriptions_chat_invite_hash, tf_stars_subscriptions_invoice_slug, tf_stars_subscriptions_photo, tf_stars_subscriptions_pricing, tf_stars_subscriptions_title, tf_stars_transactions, tf_stars_transactions_ads_proceeds_from_date, tf_stars_transactions_ads_proceeds_to_date, tf_stars_transactions_amount, tf_stars_transactions_bot_payload, tf_stars_transactions_description, tf_stars_transactions_extended_media, tf_stars_transactions_floodskip_number, tf_stars_transactions_giveaway_post_id, tf_stars_transactions_msg_id, tf_stars_transactions_paid_messages, tf_stars_transactions_peer, tf_stars_transactions_photo, tf_stars_transactions_premium_gift_months, tf_stars_transactions_stargift, tf_stars_transactions_starref_amount, tf_stars_transactions_starref_commission_permille, tf_stars_transactions_starref_peer, tf_stars_transactions_subscription_period, tf_stars_transactions_title, tf_stars_transactions_transaction_date, tf_stars_transactions_transaction_url, tf_sticker_sets, tf_sticker_sets_installed_date, tf_sticker_sets_thumb_dc_id, tf_sticker_sets_thumb_document_id, tf_sticker_sets_thumbs, tf_sticker_sets_thumb_version, tf_themes, tf_themes_document, tf_themes_emoticon, tf_themes_installs_count, tf_themes_settings, tf_todo_items, tf_todo_items_title, tf_todo_lists, tf_todo_lists_list, tf_todo_lists_title, tf_update_differences, tf_update_differences_date, tf_update_differences_pts, tf_update_differences_seq, tf_update_differences_state, tf_update_routing, tf_update_routing_ack, tf_update_routing_date, tf_update_routing_seq_start, tf_updates, tf_updates_action, tf_updates_channel, tf_updates_chat, tf_updates_date, tf_updates_folder_id, tf_updates_from, tf_updates_max_id, tf_updates_message, tf_updates_messages, tf_updates_peer, tf_updates_pts, tf_updates_pts_count, tf_updates_qts, tf_updates_status, tf_updates_still_unread_count, tf_update_state, tf_updates_top_msg_id, tf_updates_user, tf_users, tf_users_access_hash, tf_users_bot_active_users, tf_users_bot_info_version, tf_users_bot_inline_placeholder, tf_users_bot_verification_icon, tf_users_color, tf_users_emoji_status, tf_users_first_name, tf_users_lang_code, tf_users_last_name, tf_users_phone, tf_users_photo, tf_users_profile_color, tf_users_restriction_reason, tf_users_send_paid_messages_stars, tf_users_status, tf_users_stories_max_id, tf_users_username, tf_users_usernames, tf_web_pages, tf_web_pages_url

E) `TfMessageFromId.php: exists=yes` (file is 48 lines; `final class TfMessageFromId extends TfChildModel` :11, `use AccountScoped;` :13, `$table='tf_messages_from_id'` :15, `$primaryKey='id'` :17)
`message() relation: public function message(): BelongsTo` at `src/Teleframe/Mirror/Models/TfMessageFromId.php:43`, returning `$this->belongsTo(TfMessage::class, 'id', 'id')` at `TfMessageFromId.php:45`. Inverse side: `TfMessage.php:60` → `$this->hasOne(TfMessageFromId::class, 'id', 'id')`.

F) `SHARED BASE/TRAIT:` three, all declared in `src/Schema/Eloquent/` except one:

1. `TfMirrorModel` (abstract, root base) at `src/Schema/Eloquent/TfMirrorModel.php:14` — sets `public $incrementing = false` :16, `protected $keyType='int'` :17, `protected $primaryKey='id'` :18, `public $timestamps=false` :19. Used by **218** models (all of them, directly or transitively).
2. `TfChildModel` (abstract, `extends TfMirrorModel`) at `src/Schema/Eloquent/TfChildModel.php:13` — sets `protected $primaryKey='parent_id'` :15. Used directly by **143** models (`extends TfChildModel`).
3. `MirrorChildModel` (`extends TfChildModel`, this repo's hand-authored child base) at `src/Teleframe/Mirror/Models/MirrorChildModel.php:20` — sets `protected $primaryKey='account_id'` :21. Used by **41** models.
4. `trait AccountScoped` at `src/Schema/Eloquent/AccountScoped.php:18` — the only trait used by any model in the directory (182 `use AccountScoped;` lines, one per file, zero other traits present). Used by **182 of 218** models; the 36 without it are `MirrorChildModel.php` plus the 35 `MirrorChildModel` descendants that were never given the guard.

Effective-PK resolution across the tree: `id`/int ×160, `account_id`/int ×52, `bot_id`/int ×3, `link`/string ×3.

G) `NOTES:`
- `MirrorChildModel.php` is the only file with **no** `$table` (`MirrorChildModel.php:20` — class is `class`, not `abstract class`, contradicting its own docblock at :16 "Never instantiated directly").
- `TfMessageAction.php` maps to `tf_messages_service_action` (:19) and is a child of `TfMessageService` (`TfMessageService.php:59`), not of `TfMessage` — the class name omits the `Service` infix its table and siblings carry.
- 36 models lack the `AccountScoped` account-isolation trait (e.g. `TfUpdatePts.php`, `TfDialogsPts.php`, `TfChannelUpdatePts.php`), yet all of them are queried through the parents' composite-key `child()` Builder accessors (`TfUpdate.php:147`, `TfDialog.php:93`, `TfChannelUpdate.php:56`) — isolation rests on hand-written `->where('account_id', …)` clauses, not on the trait.
- Table-naming inconsistencies break the plural sibling convention: `tf_update_state` (`TfUpdateState.php:27`) vs `tf_updates_*`; `tf_sticker_sets_thumbs` (`TfStickerSetThumb.php:15`) vs `tf_sticker_sets_thumb_dc_id`; `tf_bot_apps_document` (`TfBotAppDocument.php:19`) vs `tf_bot_apps_photo`; `tf_messages_factcheck` (`TfMessageFactCheck.php:15`, no underscore).
- `TfEncryptedChat.php`, `TfGroupCall.php`, `TfQuickReply.php`, `TfSavedDialog.php` declare zero `public function` — no relations and no accessors, so `TfEncryptedChat` and `TfGroupCall` have no inbound relation from any model (no file references them in a relation call).
