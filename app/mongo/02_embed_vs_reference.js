// run: docker compose exec -T mongo mongosh --quiet --eval "$(cat app/mongo/02_embed_vs_reference.js)"
db = db.getSiblingDB("shop");
db.posts.drop(); db.comments.drop(); db.posts2.drop();

// TRAP: embed an array that never stops growing
db.posts.insertOne({ _id: 1, title: "Popular post", comments: [] });
for (let round = 0; round < 5; round++) {
  const batch = [];
  for (let i = 0; i < 2000; i++) batch.push({ user: "u" + i, text: "x".repeat(200) });
  db.posts.updateOne({ _id: 1 }, { $push: { comments: { $each: batch } } });
  print("embedded comments:", (round + 1) * 2000, " document size:", (bsonsize(db.posts.findOne({ _id: 1 })) / 1024).toFixed(0), "KB (limit 16384 KB)");
}

// FIX: reference, comments in their own collection with an index
db.posts2.insertOne({ _id: 1, title: "Popular post", commentCount: 10000 });
const docs = [];
for (let i = 0; i < 10000; i++) docs.push({ postId: 1, user: "u" + i, text: "x".repeat(200), createdAt: new Date(Date.now() - i * 1000) });
void db.comments.insertMany(docs);
db.comments.createIndex({ postId: 1, createdAt: -1 });
print("post document size:", bsonsize(db.posts2.findOne({ _id: 1 })), "bytes");
const page = db.comments.find({ postId: 1 }).sort({ createdAt: -1 }).limit(10).explain("executionStats").executionStats;
print("page of 10 comments: examined", page.totalDocsExamined, "docs,", page.executionTimeMillis, "ms");
