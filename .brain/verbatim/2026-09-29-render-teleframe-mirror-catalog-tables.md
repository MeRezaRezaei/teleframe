You are an L2 subagent in the Teleframe PHP repo at /home/me/Documents/projects/teleframe. Do EXACTLY the task below — a single read-and-render job. Do not edit any file in the repo. Do not commit, do not push.

OBJECTIVE
Two JSON data files already exist and are authoritative. Render them into ONE readable plain-text table and return it as your result text.

INPUTS
- /tmp/tf-inv/carriers.json  — keyed by tf_ table name, value = { tl, declared, key, keyFrom, base0, update:[{ctor,field,kind,line}], other:[...] }
- /tmp/tf-inv/placement2.json — keyed by tf_ table name, value = { tl, anyPlaces, anyUpdatePlaces, sites: { "<label>": { carrier, isUpdate, ctors: { "<ctor>": { places, keyClues, childRows } }, anyPlaces } } }

They contain the SAME 34 tf_ tables (the mirror catalog tables that have no `sources` edge declared).

TASK
Write a small throwaway PHP script in /tmp/tf-inv/ (NOT in the repo) that reads both JSON files and prints, for EACH of the 34 tables, a block in EXACTLY this shape:

  ## <n>. <tf_table>  [TL type: <tl>]
  declared-edge: yes|no
  catalog key: <key json>   keyFrom: <keyFrom json>
  first base column: <base0 json>
  CAN PLACE: yes|no        UPDATE-reachable: yes|no
  carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
    - <one line per carrier>
  blocking clue (only if CAN PLACE = no): <the first keyClues entry>

Rules:
- Only include the 34 tables that appear in BOTH files.
- For each carrier in placement2.json's `sites`, print one line: the site label, then `isUpdate=Y|N`, then `anyPlaces=y|n`. If anyPlaces=y, also list which ctor(s) placed it, e.g. `placed-by: botApp`.
- Order the tables by tf table name.
- Print the full 34 blocks. Do not summarise, do not truncate, do not elide with "...". Every carrier line must be present.

RETURN
Your final message must be the ENTIRE rendered output, verbatim, in one code block. Nothing else except possibly one line noting the total block count.

34 blocks rendered.

```
## 1. tf_admin_log_events  [TL type: ChannelAdminLogEvent]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - channels.adminLogResults.events [vector] isUpdate=N => places=y  placed-by: channelAdminLogEvent

## 2. tf_attach_menu_bots  [TL type: AttachMenuBot]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["bot_id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - attachMenuBots.bots [vector] isUpdate=N => places=y  placed-by: attachMenuBot
  - attachMenuBotsBot.bot [ref] isUpdate=N => places=y  placed-by: attachMenuBot

## 3. tf_bot_apps  [TL type: BotApp]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messageActionBotAllowed.app [ref] isUpdate=N => places=y  placed-by: botApp
  - messages.botApp.app [ref] isUpdate=N => places=y  placed-by: botApp

## 4. tf_bot_inline_results  [TL type: BotInlineResult]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","TEXT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messages.botResults.results [vector] isUpdate=N => places=y  placed-by: botInlineResult, botInlineMediaResult
  - messages.preparedInlineMessage.result [ref] isUpdate=N => places=y  placed-by: botInlineResult, botInlineMediaResult

## 5. tf_business_chat_links  [TL type: BusinessChatLink]
declared-edge: no
catalog key: ["link"]   keyFrom: null
first base column: ["link","TEXT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - account.businessChatLinks.links [vector] isUpdate=N => places=y  placed-by: businessChatLink

## 6. tf_chats  [TL type: Chat]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - contacts.blocked.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - contacts.blockedSlice.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.dialogs.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.dialogsSlice.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.messages.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.messagesSlice.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.channelMessages.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.chats.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.chatsSlice.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.chatFull.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - updates.difference.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - updates.differenceSlice.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - updatesCombined.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - updates.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - contacts.found.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - account.privacyRules.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - chatInviteAlready.chat [ref] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - chatInvitePeek.chat [ref] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - contacts.resolvedPeer.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - updates.channelDifferenceTooLong.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - updates.channelDifference.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - channels.channelParticipants.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - channels.channelParticipant.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.peerDialogs.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - contacts.topPeers.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - pageBlockChannel.channel [ref] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - channels.adminLogResults.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - help.recentMeUrls.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.inactiveChats.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.votesList.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - help.promoData.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.messageViews.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.discussionMessage.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - phone.groupCall.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - phone.groupParticipants.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - phone.joinAsPeers.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - account.chatThemes.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.sponsoredMessages.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.searchResultsCalendar.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - channels.sendAsPeers.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - users.userFull.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.peerSettings.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.messageReactionsList.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.forumTopics.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - account.autoSaveSettings.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - chatlists.exportedInvites.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - chatlists.chatlistInviteAlready.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - chatlists.chatlistInvite.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - chatlists.chatlistUpdates.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - stories.allStories.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - stories.stories.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - stories.storyViewsList.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - stories.peerStories.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.webPage.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.checkedGiftCode.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - premium.myBoosts.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - stats.publicForwards.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - stories.storyReactionsList.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.savedDialogs.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.savedDialogsSlice.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.quickReplies.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - account.businessChatLinks.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - account.resolvedBusinessChatLinks.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.starsStatus.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - stories.foundStories.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.starGifts.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.uniqueStarGift.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - messages.webPagePreview.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.savedStarGifts.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - contacts.sponsoredPeers.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.resaleStarGifts.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - phone.groupCallStars.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.starGiftAuctionState.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.starGiftAuctionAcquiredGifts.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden
  - payments.starGiftActiveAuctions.chats [vector] isUpdate=N => places=y  placed-by: chatEmpty, chat, chatForbidden, channel, channelForbidden

## 7. tf_dialog_filters  [TL type: DialogFilter]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - updateDialogFilter.filter [ref] isUpdate=Y => places=y  placed-by: dialogFilter, dialogFilterChatlist
  - dialogFilterSuggested.filter [ref] isUpdate=N => places=y  placed-by: dialogFilter, dialogFilterChatlist
  - chatlists.exportedChatlistInvite.filter [ref] isUpdate=N => places=y  placed-by: dialogFilter, dialogFilterChatlist
  - messages.dialogFilters.filters [vector] isUpdate=N => places=y  placed-by: dialogFilter, dialogFilterChatlist

## 8. tf_dialogs  [TL type: Dialog]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["peer","peer_type TINYINT + peer_id BIGINT"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messages.dialogs.dialogs [vector] isUpdate=N => places=y  placed-by: dialog, dialogFolder
  - messages.dialogsSlice.dialogs [vector] isUpdate=N => places=y  placed-by: dialog, dialogFolder
  - updates.channelDifferenceTooLong.dialog [ref] isUpdate=N => places=y  placed-by: dialog, dialogFolder
  - messages.peerDialogs.dialogs [vector] isUpdate=N => places=y  placed-by: dialog, dialogFolder

## 9. tf_documents  [TL type: Document]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messageMediaPhoto.video [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messageMediaDocument.alt_documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - wallPaper.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - userFull.saved_music [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - help.appUpdate.sticker [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messages.stickers.stickers [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - webPage.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messages.stickerSet.documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - botInfo.description_document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messages.savedGifs.gifs [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - botInlineMediaResult.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messages.recentStickers.stickers [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - stickerSetCovered.cover [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - stickerSetMultiCovered.covers [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - stickerSetFullCovered.documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - game.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messages.favedStickers.stickers [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - page.documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - theme.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - webPageAttributeTheme.documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - webPageAttributeStickerSet.stickers [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - webPageAttributeStarGiftCollection.icons [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - availableReaction.center_icon [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - attachMenuBotIcon.icon [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - account.savedRingtones.ringtones [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - account.savedRingtoneConverted.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - help.premiumPromo.videos [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - botApp.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - storyItem.music [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - businessIntro.sticker [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messages.availableEffects.documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - starGift.sticker [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - messages.foundStickers.stickers [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - starGiftAttributeModel.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - starGiftAttributePattern.document [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - starGiftCollection.icon [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - storyAlbum.icon_video [ref] isUpdate=N => places=y  placed-by: documentEmpty, document
  - users.savedMusic.documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document
  - richMessage.documents [vector] isUpdate=N => places=y  placed-by: documentEmpty, document

## 10. tf_encrypted_chats  [TL type: EncryptedChat]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - updateEncryption.chat [ref] isUpdate=Y => places=y  placed-by: encryptedChatEmpty, encryptedChatWaiting, encryptedChatRequested, encryptedChat, encryptedChatDiscarded

## 11. tf_folders  [TL type: Folder]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - dialogFolder.folder [ref] isUpdate=N => places=y  placed-by: folder

## 12. tf_forum_topics  [TL type: ForumTopic]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messages.messages.topics [vector] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic
  - messages.messagesSlice.topics [vector] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic
  - messages.channelMessages.topics [vector] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic
  - channelAdminLogEventActionCreateTopic.topic [ref] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic
  - channelAdminLogEventActionEditTopic.new_topic [ref] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic
  - channelAdminLogEventActionDeleteTopic.topic [ref] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic
  - channelAdminLogEventActionPinTopic.new_topic [ref] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic
  - messages.forumTopics.topics [vector] isUpdate=N => places=y  placed-by: forumTopicDeleted, forumTopic

## 13. tf_group_calls  [TL type: GroupCall]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - updateGroupCall.call [ref] isUpdate=Y => places=y  placed-by: groupCallDiscarded, groupCall
  - phone.groupCall.call [ref] isUpdate=N => places=y  placed-by: groupCallDiscarded, groupCall

## 14. tf_message_actions  [TL type: MessageAction]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["title","TEXT NOT NULL"]
CAN PLACE: no        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messageService.action [ref] isUpdate=N => places=n
blocking clue: tf_message_actions: keying column 'message_action_id' missing from payload — cannot place the fact

## 15. tf_message_entities  [TL type: MessageEntity]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["offset","INTEGER NOT NULL"]
CAN PLACE: no        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - inputMediaPoll.solution_entities [vector] isUpdate=N => places=n
  - message.entities [vector] isUpdate=N => places=n
  - updateServiceNotification.entities [vector] isUpdate=Y => places=n
  - updateShortMessage.entities [vector] isUpdate=N => places=n
  - updateShortChatMessage.entities [vector] isUpdate=N => places=n
  - updateShortSentMessage.entities [vector] isUpdate=N => places=n
  - help.appUpdate.entities [vector] isUpdate=N => places=n
  - help.termsOfService.entities [vector] isUpdate=N => places=n
  - inputBotInlineMessageMediaAuto.entities [vector] isUpdate=N => places=n
  - inputBotInlineMessageText.entities [vector] isUpdate=N => places=n
  - inputBotInlineMessageMediaWebPage.entities [vector] isUpdate=N => places=n
  - botInlineMessageMediaAuto.entities [vector] isUpdate=N => places=n
  - botInlineMessageText.entities [vector] isUpdate=N => places=n
  - botInlineMessageMediaWebPage.entities [vector] isUpdate=N => places=n
  - draftMessage.entities [vector] isUpdate=N => places=n
  - inputSingleMedia.entities [vector] isUpdate=N => places=n
  - help.deepLinkInfo.entities [vector] isUpdate=N => places=n
  - help.userInfo.entities [vector] isUpdate=N => places=n
  - pollResults.solution_entities [vector] isUpdate=N => places=n
  - messageReplyHeader.quote_entities [vector] isUpdate=N => places=n
  - sponsoredMessage.entities [vector] isUpdate=N => places=n
  - help.premiumPromo.status_entities [vector] isUpdate=N => places=n
  - textWithEntities.entities [vector] isUpdate=N => places=n
  - storyItem.entities [vector] isUpdate=N => places=n
  - inputReplyToMessage.quote_entities [vector] isUpdate=N => places=n
  - inputBusinessChatLink.entities [vector] isUpdate=N => places=n
  - businessChatLink.entities [vector] isUpdate=N => places=n
  - account.resolvedBusinessChatLinks.entities [vector] isUpdate=N => places=n
blocking clue: tf_message_entities: keying column 'message_entity_id' missing from payload — cannot place the fact

## 16. tf_message_medias  [TL type: MessageMedia]
declared-edge: no
catalog key: null   keyFrom: null
first base column: null
CAN PLACE: no        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - message.media [ref] isUpdate=N => places=n
  - messageMediaPoll.attached_media [ref] isUpdate=N => places=n
  - updateServiceNotification.media [ref] isUpdate=Y => places=n
  - updateShortSentMessage.media [ref] isUpdate=N => places=n
  - pollAnswer.media [ref] isUpdate=N => places=n
  - pollResults.solution_media [ref] isUpdate=N => places=n
  - messageReplyHeader.reply_media [ref] isUpdate=N => places=n
  - sponsoredMessage.media [ref] isUpdate=N => places=n
  - messageExtendedMedia.media [ref] isUpdate=N => places=n
  - storyItem.media [ref] isUpdate=N => places=n
  - starsTransaction.extended_media [vector] isUpdate=N => places=n
  - botPreviewMedia.media [ref] isUpdate=N => places=n
  - messages.webPagePreview.media [ref] isUpdate=N => places=n
blocking clue: tf_message_medias: keying column 'message_media_id' missing from payload — cannot place the fact

## 17. tf_messages  [TL type: Message]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messages.dialogs.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.dialogsSlice.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.messages.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.messagesSlice.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.channelMessages.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - updateNewMessage.message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateNewChannelMessage.message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateEditChannelMessage.message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateEditMessage.message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateNewScheduledMessage.message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateQuickReplyMessage.message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateBotNewBusinessMessage.reply_to_message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateBotEditBusinessMessage.reply_to_message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateBusinessBotCallbackQuery.reply_to_message [ref] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updateBotGuestChatQuery.reference_messages [vector] isUpdate=Y => places=y  placed-by: messageEmpty, message
  - updates.difference.new_messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - updates.differenceSlice.new_messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - updates.channelDifferenceTooLong.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - updates.channelDifference.new_messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.peerDialogs.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - channelAdminLogEventActionUpdatePinned.message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - channelAdminLogEventActionEditMessage.new_message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - channelAdminLogEventActionDeleteMessage.message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - channelAdminLogEventActionStopPoll.message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - channelAdminLogEventActionSendMessage.message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.discussionMessage.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.searchResultsCalendar.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.forumTopics.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - storyViewPublicForward.message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - publicForwardMessage.message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - storyReactionPublicForward.message [ref] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.savedDialogs.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.savedDialogsSlice.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message
  - messages.quickReplies.messages [vector] isUpdate=N => places=y  placed-by: messageEmpty, message

## 18. tf_phone_calls  [TL type: PhoneCall]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - updatePhoneCall.phone_call [ref] isUpdate=Y => places=y  placed-by: phoneCallEmpty, phoneCallWaiting, phoneCallRequested, phoneCallAccepted, phoneCall, phoneCallDiscarded
  - phone.phoneCall.phone_call [ref] isUpdate=N => places=y  placed-by: phoneCallEmpty, phoneCallWaiting, phoneCallRequested, phoneCallAccepted, phoneCall, phoneCallDiscarded

## 19. tf_photos  [TL type: Photo]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - chatFull.chat_photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - channelFull.chat_photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - messageMediaPhoto.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - messageMediaDocument.video_cover [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - messageActionChatEditPhoto.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - messageActionSuggestProfilePhoto.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - userFull.fallback_photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - photos.photos.photos [vector] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - photos.photosSlice.photos [vector] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - photos.photo.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - webPage.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - chatInvite.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - botInfo.description_photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - botInlineMediaResult.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - game.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - channelAdminLogEventActionChangePhoto.new_photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - page.photos [vector] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - sponsoredMessage.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - botApp.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - requestedPeerUser.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - requestedPeerChat.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - requestedPeerChannel.photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - storyAlbum.icon_photo [ref] isUpdate=N => places=y  placed-by: photoEmpty, photo
  - richMessage.photos [vector] isUpdate=N => places=y  placed-by: photoEmpty, photo

## 20. tf_quick_replies  [TL type: QuickReply]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["shortcut_id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - updateQuickReplies.quick_replies [vector] isUpdate=Y => places=y  placed-by: quickReply
  - updateNewQuickReply.quick_reply [ref] isUpdate=Y => places=y  placed-by: quickReply
  - messages.quickReplies.quick_replies [vector] isUpdate=N => places=y  placed-by: quickReply

## 21. tf_reactions  [TL type: Reaction]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["emoticon","TEXT NOT NULL"]
CAN PLACE: no        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - updateSentStoryReaction.reaction [ref] isUpdate=Y => places=n
  - updateBotMessageReaction.new_reactions [vector] isUpdate=Y => places=n
  - updateNewStoryReaction.reaction [ref] isUpdate=Y => places=n
  - config.reactions_default [ref] isUpdate=N => places=n
  - reactionCount.reaction [ref] isUpdate=N => places=n
  - messagePeerReaction.reaction [ref] isUpdate=N => places=n
  - chatReactionsSome.reactions [vector] isUpdate=N => places=n
  - messages.reactions.reactions [vector] isUpdate=N => places=n
  - storyItem.sent_reaction [ref] isUpdate=N => places=n
  - storyView.reaction [ref] isUpdate=N => places=n
  - mediaAreaSuggestedReaction.reaction [ref] isUpdate=N => places=n
  - storyReaction.reaction [ref] isUpdate=N => places=n
  - savedReactionTag.reaction [ref] isUpdate=N => places=n
blocking clue: tf_reactions: keying column 'reaction_id' missing from payload — cannot place the fact

## 22. tf_saved_dialogs  [TL type: SavedDialog]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["peer","peer_type TINYINT + peer_id BIGINT"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messages.savedDialogs.dialogs [vector] isUpdate=N => places=y  placed-by: savedDialog, monoForumDialog
  - messages.savedDialogsSlice.dialogs [vector] isUpdate=N => places=y  placed-by: savedDialog, monoForumDialog

## 23. tf_saved_reaction_tags  [TL type: SavedReactionTag]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["reaction","FK→Reaction"]
CAN PLACE: no        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messages.savedReactionTags.tags [vector] isUpdate=N => places=n
blocking clue: tf_saved_reaction_tags: keying column 'saved_reaction_tag_id' missing from payload — cannot place the fact

## 24. tf_saved_star_gifts  [TL type: SavedStarGift]
declared-edge: no
catalog key: ["id"]   keyFrom: {"id":"gift.id"}
first base column: ["date","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - payments.savedStarGifts.gifts [vector] isUpdate=N => places=y  placed-by: savedStarGift

## 25. tf_stars_subscriptions  [TL type: StarsSubscription]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","TEXT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - payments.starsStatus.subscriptions [vector] isUpdate=N => places=y  placed-by: starsSubscription

## 26. tf_stars_transactions  [TL type: StarsTransaction]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","TEXT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - payments.starsStatus.history [vector] isUpdate=N => places=y  placed-by: starsTransaction

## 27. tf_sticker_sets  [TL type: StickerSet]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - channelFull.emojiset [ref] isUpdate=N => places=y  placed-by: stickerSet
  - messages.allStickers.sets [vector] isUpdate=N => places=y  placed-by: stickerSet
  - messages.stickerSet.set [ref] isUpdate=N => places=y  placed-by: stickerSet
  - stickerSetCovered.set [ref] isUpdate=N => places=y  placed-by: stickerSet
  - stickerSetMultiCovered.set [ref] isUpdate=N => places=y  placed-by: stickerSet
  - stickerSetFullCovered.set [ref] isUpdate=N => places=y  placed-by: stickerSet
  - stickerSetNoCovered.set [ref] isUpdate=N => places=y  placed-by: stickerSet

## 28. tf_story_items  [TL type: StoryItem]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messageMediaStory.story [ref] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - updateStory.story [ref] isUpdate=Y => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - webPageAttributeStory.story [ref] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - stories.stories.stories [vector] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - storyViewPublicRepost.story [ref] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - peerStories.stories [vector] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - publicForwardStory.story [ref] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - storyReactionPublicRepost.story [ref] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem
  - foundStory.story [ref] isUpdate=N => places=y  placed-by: storyItemDeleted, storyItemSkipped, storyItem

## 29. tf_themes  [TL type: Theme]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: yes
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - updateTheme.theme [ref] isUpdate=Y => places=y  placed-by: theme
  - account.themes.themes [vector] isUpdate=N => places=y  placed-by: theme

## 30. tf_todo_items  [TL type: TodoItem]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","INTEGER NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - messageActionTodoAppendTasks.list [vector] isUpdate=N => places=y  placed-by: todoItem
  - todoList.list [vector] isUpdate=N => places=y  placed-by: todoItem

## 31. tf_todo_lists  [TL type: TodoList]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["title","FK→TextWithEntities"]
CAN PLACE: no        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - inputMediaTodo.todo [ref] isUpdate=N => places=n
  - messageMediaToDo.todo [ref] isUpdate=N => places=n
blocking clue: tf_todo_lists: keying column 'todo_list_id' missing from payload — cannot place the fact

## 32. tf_users  [TL type: User]
declared-edge: no
catalog key: null   keyFrom: null
first base column: ["id","BIGINT NOT NULL"]
CAN PLACE: yes        UPDATE-reachable: no
carriers (label [ctor field kind line] isUpdate=Y/N => places=y/n)
  - auth.authorization.user [ref] isUpdate=N => places=y  placed-by: userEmpty, user
  - contacts.contacts.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - contacts.importedContacts.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - contacts.blocked.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - contacts.blockedSlice.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - messages.dialogs.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - messages.dialogsSlice.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - messages.messages.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - messages.messagesSlice.users [vector] isUpdate=N => places=y  placed-by: userEmpty, user
  - messages.channelMessages.users [vector] isUpdate=N => places=y  placed-by
