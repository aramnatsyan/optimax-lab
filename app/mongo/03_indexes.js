db = db.getSiblingDB("shop");
db.orders.updateOne({"items.name":"Oakley"}, {$inc:{"items.$.qty":1, total:120}});
printjson(db.orders.findOne({}, {_id:0, items:1, total:1}));

db.big.drop();
const st = ["new","paid","shipped","cancelled"];
for (let b = 0; b < 100; b++) {
  const docs = [];
  for (let i = 0; i < 10000; i++) {
    const n = b * 10000 + i;
    docs.push({ userId: n % 50000, status: st[n % 4], total: (n % 500) + 1, createdAt: new Date(1700000000000 + n * 60000) });
  }
  db.big.insertMany(docs, { ordered: false });
}
print("documents:", db.big.countDocuments());

function show(label, cur) {
  const e = cur.explain("executionStats").executionStats;
  const stage = JSON.stringify(cur.explain().queryPlanner.winningPlan).match(/COLLSCAN|IXSCAN/)[0];
  print(label.padEnd(34), stage.padEnd(9), "examined:", String(e.totalDocsExamined).padStart(8), " returned:", String(e.nReturned).padStart(4), " ms:", e.executionTimeMillis);
}
show("1. userId=777, no index", db.big.find({ userId: 777 }));
db.big.createIndex({ userId: 1 });
show("2. userId=777, index(userId)", db.big.find({ userId: 777 }));
show("3. status+sort, no compound", db.big.find({ status: "paid" }).sort({ createdAt: -1 }).limit(50));
db.big.createIndex({ status: 1, createdAt: -1 });
show("4. status+sort, index(status,date)", db.big.find({ status: "paid" }).sort({ createdAt: -1 }).limit(50));
show("5. covered: only userId", db.big.find({ userId: 777 }, { _id: 0, userId: 1 }));
