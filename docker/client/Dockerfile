FROM node:20-alpine

WORKDIR /app

# Install dependencies
COPY ../../client/package*.json ./
RUN npm install

# Copy application
COPY ../../client .

EXPOSE 5173

CMD ["npm", "run", "dev", "--", "--host"]
