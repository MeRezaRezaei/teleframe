# Verbatim — 2026-09-24 (package scope for release: notification/logger core + telegram-as-backup-store + mtproto-all + passport + bot/user app framework)

> Source: user text to the main agent (verbatim-goal-driven cycle), 2026-09-24.
> Spelling fixed only; words kept whole, order kept, nothing paraphrased.

ok i am going to add another verbatim for now i need a version of this
package to be ready and it must only have these things that i am about to
say and they are

first the notification system its more like logger system but no one uses
telegram for high rate of notifications it can happen inside a channel using
a bot or inside bot session or inside a supergroup managing by the bot so it
can use different topics as different predefined log levels so things are
more managed and it's just like using a queue to queue sending that message
into that channel with the way it should get there but its constraints must
have been managed since telegram has limits for message length and files so
the log or whatever it is in shape separates into two sections one is long
section that will be files and one is the message context and the metadata
and a brief start of things gets into context the rest will be injected into
files and those files should contain way that lets browser renders them like
if it is laravel exception the exception should be rendered and the final
html gets there and so on

for this section you must do an enhanced check on what one can send or
cannot also if they have premium or not since if they have premium the limit
will be lost and we have a lot of other things to do but after all as you can
see having the facade for calling a special kind of work is the predefined
of them since all of these or other actions needs some calculations that are
the same whether you want to send a message as bot service or as notifier
the process of sending won't change and most of the time you can see the
correct way of it inside telegram codes so this is the first thing and it's
too important also it's the core it can notify it can log it can report even
it can notify if something did not come into a log channel as a result of
failures since if a database backup did not come it means something is
breaking so the temporal schedule can be used to notify in case the update
related to backup did not come in time.

next thing is the app that converts telegram into a permanent backup storage
with ftp or rsync or s3 api the s3 is good and it should treat telegram as a
backup storage it make files into 4 gig chunks and put a pass and sends them
into a channel and the metadata of them will be the message context and also
it can put a lot of context in message using a coding string so telegram
cannot see what is inside the file and it's going to treat the same thing
with channels and groups with the backup too but this time it can't be a bot
chat but channels and groups have the ability that you can add someone into
them for backup or you can make them public but put pass on whatever you send
there and it's only a matter of managing indexes and so on

also one thing is the default behaviour is it will be installed in a laravel
so it can simply dump the laravel database and make a backup from it in
schedules to a channel in accounts it has this kind is very important and
one kind of backup is the kind that we do pure since we want to use the hash
that telegram gives us as media hash somewhere else like a private channel
that we store our backups of pictures and for posting them in our public
channel we just pass the hash telegram gives this kind is very important it
helps keeping storage of laravel free and also using the content as needed
this helps archiving data very easy too since we delete something in main
laravel storage but its hash in telegram is still in database and the file is
in the channel we can store big data and keep our hot data and cold data
intact.

the final is this app must be able to do whatever telegram activity needed
using mtproto call both for user and bot

next is telegram passport it must be able to let laravel users login using
it when one configures them.

also we need a way to make bot and user apps that are going to respond to
some updates and or schedule telegram calls they do and so on. consider
something like this if i want to connect my ai to read my telegram messages
and answer them i should be able to or saying something in chats triggers
our bots and things that lets me make effective bots using the power we have
here with data models database observers redis hot reload and whatever we
did for this project until now in fact it's a core package that is going to
let me make programs of telegram using it it supposed to have this concern
to handle the telegram part for me and just give me a facade in codes to
call for what i want from it.