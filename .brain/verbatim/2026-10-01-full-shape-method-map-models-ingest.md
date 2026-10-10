# Verbatim — 2026-10-01 (The full-shape method: map first, models second, ingest last)

## Session: the operator defines the order, and the order is the point

`2026-10-01`
> ok this is the way yu must act you will get on it and making plans for making the full fix from the exact start to exact end you first make sub agents to fully find out what is worng so it lets you to plan in paraellel fix this isthe way you must get the mtproto end points which i t is availble in codes as truth and gradually make all the full shape of data by invetigating what is related to what and sotre it as a doc and refrance to the method of mtproto doc or json in the app to any agent folllowing it can determine the shape of data as a final thing. then you make sure about the shape of data so you can start another step to build the models and relations to let you actaully relate thing aand deetermine depandancy of info since updates may come but lacking a depandant data might lead to query fail so you must make the full shpae and the full shpae refrences the docs that refrences the methods of mtproto until this point we can say we know what kind of method needs what models for ingesting and this is the final full map you must make to later on make the ingest and this lets you request for any misiong data while you ingest so from any point in history you started reciving updates you can make the full relational database form it and put the new updates into models and the pipe line of ingest this is the methoddology you must store as new verbatim and do the thing in full power brain

## The order, in the operator's own sequence — and the reason for the order

This is the methodology, and it is **staged, in this order, and the order is the
point**:

1. **Subagents first, to fully find out what is wrong**, so the fix can be planned
   *in parallel* rather than guessed at serially.
2. **The MTProto endpoints that are available in code are the TRUTH.** Not the
   docs, not memory — what the code actually carries. The MTProto method docs / JSON
   shipped in the app are the reference.
3. **Gradually build the FULL SHAPE of data** by investigating *what is related to
   what*, and **store it as a doc** that references the MTProto method doc or JSON —
   so that **any agent following it can determine the shape of the data** as a final
   thing. It is a map other agents can follow, not a private conclusion.
4. **Only once the shape is established**, start the next step: build the **models
   and relations**, so things can actually be related and **the dependency of
   information determined**. The reason given is operational, not aesthetic:
   *"since updates may come but lacking a dependant data might lead to query
   fail"*.
5. At that point: **we know what kind of method needs what models for ingesting.**
   That is the **final full map**.
6. **Then** make the ingest, which *"lets us request for any missing data while you
   ingest"*.
7. The payoff: **from any point in history, once you started receiving updates, you
   can make the full relational database form it and put the new updates into
   models** — the pipeline of ingest.

## The governing idea, stated in the operator's words

*"since updates may come but lacking a dependant data might lead to query fail so
you must make the full shape"*

A Telegram update is not self-contained. An update that names an entity whose
dependent rows were never fetched is a query that fails at read time, long after
the update was accepted. So the shape must be known **before** ingest begins, and it
must be derived from the code that actually carries the data.

This is also why the ingest may **request missing data while ingesting**: because the
map already says what each method needs, the ingester can ask for exactly what is
absent instead of storing a row that cannot be joined.
