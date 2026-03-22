module.exports = {
  apps: [
    {
      name: 'crm-frontend',
      cwd: __dirname,
      script: 'node_modules/next/dist/bin/next',
      args: 'start -p 3000',
      env: {
        NODE_ENV: 'production',
        PORT: 3000,
        NEXT_PUBLIC_API_URL: process.env.NEXT_PUBLIC_API_URL || 'https://api.ramoul.me',
      },
      max_restarts: 3,
      autorestart: true,
    },
  ],
};
