-- Create devlift_user
CREATE USER devlift_user WITH PASSWORD 'devlift_secure_password';

-- Grant privileges on devlift database
GRANT ALL PRIVILEGES ON DATABASE devlift TO devlift_user;

-- Connect and grant schema privileges
\c devlift

ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO devlift_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO devlift_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON FUNCTIONS TO devlift_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TYPES TO devlift_user;

GRANT USAGE ON SCHEMA public TO devlift_user;
GRANT CREATE ON SCHEMA public TO devlift_user;

