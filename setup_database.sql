-- ═══════════════════════════════════════════════════════════════════════════
--  BLOG FORGE — PostgreSQL Database Setup Script
--  Run this in pgAdmin's Query Tool (connected to your target database)
--  Step 1: Create database named "blogdb" first, then run this script.
-- ═══════════════════════════════════════════════════════════════════════════

-- ─── Safety: Drop tables if they exist (comment out if not needed) ──────────
DROP TABLE IF EXISTS reactions    CASCADE;
DROP TABLE IF EXISTS subscribers  CASCADE;
DROP TABLE IF EXISTS comments     CASCADE;
DROP TABLE IF EXISTS blogs        CASCADE;
DROP TABLE IF EXISTS users        CASCADE;

-- ─── 1. USERS ────────────────────────────────────────────────────────────────
CREATE TABLE users (
    user_id         SERIAL          PRIMARY KEY,
    username        VARCHAR(100)    NOT NULL UNIQUE,
    hashed_password VARCHAR(255)    NOT NULL,
    join_date       TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE  users              IS 'Registered blog platform accounts';
COMMENT ON COLUMN users.user_id      IS 'Auto-incremented primary key';
COMMENT ON COLUMN users.username     IS 'Unique display name';
COMMENT ON COLUMN users.hashed_password IS 'bcrypt hashed password (never plain text)';
COMMENT ON COLUMN users.join_date    IS 'Account creation timestamp';

-- ─── 2. BLOGS ────────────────────────────────────────────────────────────────
CREATE TABLE blogs (
    blog_id         SERIAL          PRIMARY KEY,
    creator_id      INTEGER         NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    title           VARCHAR(255)    NOT NULL,
    content         TEXT            NOT NULL,
    publish_date    TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE  blogs             IS 'Blog posts created by content creators';
COMMENT ON COLUMN blogs.creator_id  IS 'FK → users.user_id (the author)';

-- ─── 3. COMMENTS ─────────────────────────────────────────────────────────────
CREATE TABLE comments (
    comment_id      SERIAL          PRIMARY KEY,
    user_id         INTEGER         NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    blog_id         INTEGER         NOT NULL REFERENCES blogs(blog_id) ON DELETE CASCADE,
    content         TEXT            NOT NULL,
    comment_date    TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE  comments          IS 'User comments on blog posts';
COMMENT ON COLUMN comments.user_id  IS 'FK → users.user_id (commenter)';
COMMENT ON COLUMN comments.blog_id  IS 'FK → blogs.blog_id (target post)';

-- ─── 4. SUBSCRIBERS ──────────────────────────────────────────────────────────
CREATE TABLE subscribers (
    subscription_id SERIAL          PRIMARY KEY,
    follower_id     INTEGER         NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    author_id       INTEGER         NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    status          VARCHAR(20)     DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    CONSTRAINT no_self_follow       CHECK (follower_id <> author_id),
    CONSTRAINT unique_subscription  UNIQUE (follower_id, author_id)
);

COMMENT ON TABLE  subscribers           IS 'Follow/subscription relationships between users';
COMMENT ON COLUMN subscribers.follower_id IS 'The user who is following';
COMMENT ON COLUMN subscribers.author_id  IS 'The user being followed';
COMMENT ON COLUMN subscribers.status     IS 'active | inactive';

-- ─── 5. REACTIONS ────────────────────────────────────────────────────────────
CREATE TABLE reactions (
    reaction_id     SERIAL          PRIMARY KEY,
    user_id         INTEGER         NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    target_id       INTEGER         NOT NULL,
    target_type     VARCHAR(20)     NOT NULL CHECK (target_type IN ('blog', 'comment')),
    type            VARCHAR(20)     NOT NULL CHECK (type IN ('like','love','haha','wow','sad','angry'))
);

COMMENT ON TABLE  reactions             IS 'Emoji reactions on blogs or comments';
COMMENT ON COLUMN reactions.target_id   IS 'ID of the target (blog_id or comment_id)';
COMMENT ON COLUMN reactions.target_type IS 'blog | comment';
COMMENT ON COLUMN reactions.type        IS 'like | love | haha | wow | sad | angry';

-- ─── Indexes for query performance ───────────────────────────────────────────
CREATE INDEX idx_blogs_creator       ON blogs(creator_id);
CREATE INDEX idx_comments_user       ON comments(user_id);
CREATE INDEX idx_comments_blog       ON comments(blog_id);
CREATE INDEX idx_subscribers_follower ON subscribers(follower_id);
CREATE INDEX idx_subscribers_author  ON subscribers(author_id);
CREATE INDEX idx_reactions_user      ON reactions(user_id);
CREATE INDEX idx_reactions_target    ON reactions(target_id, target_type);

-- ═══════════════════════════════════════════════════════════════════════════
--  SEED DATA — Sample records to test CRUD operations
-- ═══════════════════════════════════════════════════════════════════════════

-- Users (passwords are bcrypt hashes of 'password123')
INSERT INTO users (username, hashed_password, join_date) VALUES
    ('alice_writer',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-01-15 09:00:00'),
    ('bob_dev',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-02-20 10:30:00'),
    ('charlie_reads',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-03-05 14:00:00'),
    ('diana_tech',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-04-10 08:15:00'),
    ('evan_blogs',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-05-01 11:45:00');

-- Blogs
INSERT INTO blogs (creator_id, title, content, publish_date) VALUES
    (1, 'Getting Started with PostgreSQL',
     'PostgreSQL is a powerful open-source relational database. In this post, we explore its key features including ACID compliance, JSON support, and advanced indexing.',
     '2024-06-01 10:00:00'),
    (1, 'Advanced SQL Joins Explained',
     'Understanding INNER, LEFT, RIGHT, and FULL OUTER joins is crucial for any backend developer. This guide breaks down each join type with practical examples.',
     '2024-06-15 14:00:00'),
    (2, 'Building REST APIs with PHP',
     'PHP remains a solid choice for backend development. We walk through building a clean REST API using PDO and best practices for security.',
     '2024-07-01 09:30:00'),
    (4, 'ER Diagrams: A Practical Guide',
     'Entity-Relationship diagrams help visualize database schemas before building them. We cover notation, cardinality, and translating ERDs to SQL.',
     '2024-07-20 11:00:00'),
    (2, 'Password Hashing Best Practices',
     'Never store passwords in plain text. This post covers bcrypt, Argon2, and proper salting strategies for secure authentication systems.',
     '2024-08-05 16:00:00');

-- Comments
INSERT INTO comments (user_id, blog_id, content, comment_date) VALUES
    (2, 1, 'Great introduction! Very helpful for beginners.', '2024-06-02 08:00:00'),
    (3, 1, 'Could you add a section on indexes? That would be super useful.', '2024-06-03 10:00:00'),
    (3, 2, 'The FULL OUTER JOIN example really cleared things up for me.', '2024-06-16 12:00:00'),
    (1, 3, 'Nice work on the PDO examples. Security section is spot on!', '2024-07-02 09:00:00'),
    (5, 4, 'ER diagrams saved my database design exam, great post!', '2024-07-21 15:00:00'),
    (4, 5, 'bcrypt is the way to go. Argon2 is also worth exploring more.', '2024-08-06 11:00:00');

-- Subscribers
INSERT INTO subscribers (follower_id, author_id, status) VALUES
    (2, 1, 'active'),
    (3, 1, 'active'),
    (4, 1, 'inactive'),
    (3, 2, 'active'),
    (5, 2, 'active'),
    (1, 4, 'active');

-- Reactions
INSERT INTO reactions (user_id, target_id, target_type, type) VALUES
    (2, 1, 'blog',    'like'),
    (3, 1, 'blog',    'love'),
    (4, 1, 'blog',    'like'),
    (5, 2, 'blog',    'wow'),
    (1, 3, 'blog',    'like'),
    (3, 5, 'blog',    'love'),
    (2, 1, 'comment', 'like'),
    (4, 3, 'comment', 'haha'),
    (5, 5, 'comment', 'love');

-- ═══════════════════════════════════════════════════════════════════════════
--  VERIFICATION QUERIES — Run to confirm data loaded correctly
-- ═══════════════════════════════════════════════════════════════════════════

-- Check record counts
SELECT 'users'       AS tbl, COUNT(*) AS cnt FROM users
UNION ALL
SELECT 'blogs',       COUNT(*) FROM blogs
UNION ALL
SELECT 'comments',    COUNT(*) FROM comments
UNION ALL
SELECT 'subscribers', COUNT(*) FROM subscribers
UNION ALL
SELECT 'reactions',   COUNT(*) FROM reactions;

-- Sample join query: blogs with author names
SELECT b.blog_id, u.username AS author, b.title, b.publish_date
FROM blogs b
JOIN users u ON b.creator_id = u.user_id
ORDER BY b.blog_id;
