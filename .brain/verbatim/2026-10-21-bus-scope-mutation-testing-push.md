WORK AREA: Mutation Testing - Bus Scope Final Push

CONTEXT: From .brain/evidence/mutation-bus-scope-2026-10-20.md:
- Current: 7.9% skip rate (37/469), 67% Covered MSI, 92% measured scope
- Target: <5% skip rate, ≥80% Covered MSI
- Remaining escaped mutants by priority:
  1. Concat/ConcatOperandRemoval (36%/47% MSI) - RedisStreamSink::accountIdFor(), RouteTable::matchConstructorIn(), StreamSchema::fields()
  2. LogicalAnd/LogicalOr (40%/100% MSI) - IngestConsumer::commit(), RedisStreamSink::handleCommitted(), RouteTable::matchConstructorIn()
  3. CastInt/CastString (20%/40% MSI) - StreamSchema::canonicalise(), RedisStreamSink::accountIdFor()
  4. MethodCallRemoval (57% MSI) - Various
  5. IncrementInteger/DecrementInteger (68%/63% MSI) - IngestConsumer::consumeOnce(), RedisStreamSink::handleCommitted()

REPOSITORY: /home/codeh/Documents/projects/teleframe

TASK: Add targeted tests to kill remaining escaped mutants and reach <5% skip, ≥80% MSI
1. Add string concatenation tests for RedisStreamSink::accountIdFor(), RouteTable::matchConstructorIn()
2. Add boolean logic tests for IngestConsumer::commit(), RedisStreamSink::handleCommitted()
3. Add type casting tests for RedisStreamSink::accountIdFor(), RouteTable::matchConstructorIn()
4. Add method call verification tests for key method calls
5. Add boundary condition tests for IngestConsumer::consumeOnce()

SPECIFIC DELIVERABLES:
- New test methods in existing test files (StreamSchemaTest, IngestConsumerTest, RouteTableTest, RedisStreamSinkTest)
- Run mutation gate: sh bin/run-mutation-gate.sh bus 80
- Achieve: skip rate <5%, Covered MSI ≥80%
- All existing tests still pass

PARALLEL CONSTRAINT: Owns tests/Bus/, tests/Core/MTProto/Transport/*.php (only test additions). Do NOT touch never-commit list.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe
