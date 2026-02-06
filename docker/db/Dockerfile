FROM postgres:15

# Use default postgres user for init
ENV POSTGRES_PASSWORD=docker
ENV POSTGRES_DB=devlift
ENV POSTGRES_USER=postgres

# Copy schema
COPY . /app/database

# Create init script in proper location
RUN mkdir -p /docker-entrypoint-initdb.d

# Copy all SQL files with numeric prefixes for correct order
# Docker runs them alphabetically, so we use 00-, 01-, etc.
COPY docker/db/init.sql /docker-entrypoint-initdb.d/00-init.sql
COPY src/Database/schema.sql /docker-entrypoint-initdb.d/01-schema.sql
COPY src/Database/views.sql /docker-entrypoint-initdb.d/02-views.sql
COPY src/Database/functions.sql /docker-entrypoint-initdb.d/03-functions.sql
COPY src/Database/triggers.sql /docker-entrypoint-initdb.d/04-triggers.sql
COPY src/Database/seeds.sql /docker-entrypoint-initdb.d/05-seeds.sql