<?php

declare(strict_types=1);

namespace Naluz\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Guards the lessons of the 2.1.0 deploy: a Docker health check stopped a working container on the production Swarm. */
final class DeploymentFilesTest extends TestCase
{
    private function file(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    public function testTheImageHasNoDockerHealthcheck(): void
    {
        $dockerfile = $this->file('Dockerfile');
        $this->assertDoesNotMatchRegularExpression('/^\s*HEALTHCHECK\b/mi', $dockerfile);
    }

    public function testTheImageHasEveryDatabaseDriverTheDocsPromise(): void
    {
        $dockerfile = $this->file('Dockerfile');
        foreach (['pdo_pgsql', 'pdo_mysql'] as $driver) {
            $this->assertStringContainsString($driver, $dockerfile, $driver . ': "could not find driver" stopped the first deploy of 3.0.0');
        }
    }

    public function testTheStackRunsNoHealthChecks(): void
    {
        $stack = $this->file('deploy/docker-stack.yml');
        $this->assertMatchesRegularExpression('/^\s+healthcheck:\s*\n\s+disable:\s*true\s*$/m', $stack, 'Swarm health check disabled');
        $this->assertStringNotContainsString('loadbalancer.healthcheck', $stack, 'no Traefik health check labels');
    }

    public function testTheStackDeploysTheImageTheReleasePushes(): void
    {
        $this->assertStringContainsString('image: ${LOM_IMAGE:-taliffsss/loveofmylife}:${LOM_VERSION:-latest}', $this->file('deploy/docker-stack.yml'));
        $release = $this->file('.github/workflows/release.yml');
        $this->assertStringContainsString("secrets.DOCKER_IMAGE || vars.DOCKER_IMAGE || 'taliffsss/loveofmylife'", $release, 'the image name may be a secret or a variable');
        $this->assertStringContainsString("LOM_IMAGE='\${IMAGE}'", $release);
    }

    public function testEveryDeployChecksTheLiveSite(): void
    {
        $release = $this->file('.github/workflows/release.yml');
        $this->assertStringContainsString('Wait until the new version is running', $release);
        $this->assertStringContainsString('Check the live site answers', $release);
        $this->assertStringContainsString('/api/ping', $release);
    }

    public function testNginxLogsToTheContainerLog(): void
    {
        $nginx = $this->file('docker/nginx/default.conf');
        $this->assertStringContainsString('access_log /dev/stdout;', $nginx);
        $this->assertStringContainsString('error_log /dev/stderr warn;', $nginx);
    }

    public function testNginxPassesTheVisitorsAddressBehindTraefik(): void
    {
        $nginx = $this->file('docker/nginx/default.conf');
        $this->assertStringContainsString('real_ip_header X-Forwarded-For;', $nginx);
        $this->assertStringContainsString('real_ip_recursive on;', $nginx);
        $this->assertStringContainsString('set_real_ip_from 10.0.0.0/8;', $nginx, 'the Swarm overlay network');
    }

    /** The product's domain reaches the app on a normal certificate; own addresses are off, so their wildcard routers are only comments. */
    public function testTheStackRoutesTheProductAndKeepsOwnAddressesOff(): void
    {
        $stack = $this->file('deploy/docker-stack.yml');
        $this->assertSame(1, preg_match('/^SAAS_DOMAIN=(\S+)$/m', $this->file('deploy/.env.production.example'), $m));
        $domain = $m[1];
        $this->assertSame('loveofmylife.love', $domain);
        $this->assertStringContainsString("traefik.http.routers.loveofmylife.rule=Host(`{$domain}`)", $stack);
        $this->assertStringContainsString("traefik.http.routers.loveofmylife-http.rule=Host(`{$domain}`)", $stack);
        $this->assertStringContainsString('traefik.http.routers.loveofmylife.tls.certresolver=letsencrypt"', $stack);
        $this->assertStringContainsString('traefik.http.routers.loveofmylife-http.middlewares=redirect-to-https@file', $stack);

        $live = (string) preg_replace('/^\s*#.*$/m', '', $stack);
        $this->assertStringNotContainsString('HostRegexp', $live, 'no wildcard router while own addresses are off');
        $this->assertStringNotContainsString('letsencrypt-dns', $live);
        $this->assertStringContainsString('# - "traefik.http.routers.loveofmylife-pages.tls.domains[0].sans=*.' . $domain . '"', $stack, 'the wildcard labels are ready to uncomment');
        $this->assertMatchesRegularExpression('/^SUBDOMAINS_ENABLED=false$/m', $this->file('deploy/.env.production.example'));
    }

    public function testNothingNamesTheOldSiteAnyMore(): void
    {
        foreach (['deploy/docker-stack.yml', '.github/workflows/release.yml', 'deploy/.env.production.example', 'docker-compose.yml', 'DEPLOY.md', 'README.md'] as $file) {
            $text = $this->file($file);
            $this->assertStringNotContainsString('jinelin', $text, $file);
            $this->assertStringNotContainsString('markanthonynaluz', $text, $file);
        }
    }

    /** A release of branch main-v2 uses its own image variable and deploy path. */
    public function testReleasesOfMainV2UseTheirOwnImageAndDeployPath(): void
    {
        $release = $this->file('.github/workflows/release.yml');
        $this->assertStringContainsString('vars.SAAS_DOCKER_IMAGE', $release);
        $this->assertStringContainsString('secrets.SAAS_DEPLOY_PATH || vars.SAAS_DEPLOY_PATH', $release);
        $this->assertStringContainsString('"main-v2"', $release);
        $this->assertStringContainsString("secrets.SAAS_DOCKERHUB_TOKEN || secrets.DOCKERHUB_TOKEN", $release, 'main-v2 pushes with its own Docker Hub token');
        $this->assertStringContainsString('v2: ${{ steps.c.outputs.v2 }}', $release);
        $this->assertStringContainsString("secrets.DOCKER_IMAGE || vars.DOCKER_IMAGE || 'taliffsss/loveofmylife'", $release, 'the image name may be a secret or a variable');
        $this->assertSame(3, substr_count($release, 'Image name needs the Docker Hub namespace'), 'every job that uses the image adds the account name when it is missing');
        foreach (['ACCESS_KEY', 'SECRET_KEY', 'BUCKET', 'REGION', 'ENDPOINT_URL', 'FOLDER', 'CDN_URL'] as $key) {
            $this->assertStringContainsString('secrets.SAAS_SPACES_' . $key, $release, $key);
        }
        $this->assertStringContainsString("env.V2 == 'true' && env.HAS_SAAS_SPACES == 'true'", $release, 'only main-v2 writes the Spaces settings');
        $this->assertStringContainsString('SAAS_DEPLOY_PATH, which is not set', $release, 'main-v2 never falls back to the old deploy path');
    }

    /** docker stack deploy interpolates `$`: a lone one ("…com$`") is refused with "invalid interpolation format". */
    public function testEveryDollarInTheStackIsAVariableOrEscaped(): void
    {
        $stack = (string) preg_replace('/^\s*#.*$/m', '', $this->file('deploy/docker-stack.yml'));
        $this->assertDoesNotMatchRegularExpression('/(?<!\$)\$(?![${])/', str_replace('$$', '', $stack));
    }

    /** nginx answers files with these extensions itself (try_files … =404), so a PHP route must never end with one. */
    public function testNoRouteEndsWithAnExtensionNginxServesItself(): void
    {
        $nginx = $this->file('docker/nginx/default.conf');
        $this->assertSame(1, preg_match('/location ~\* \\\.\(([^)]+)\)\$/', $nginx, $m), 'static location found');
        $static = '/\.(' . $m[1] . ')$/i';
        preg_match_all("/->(?:get|post|put|delete|patch)\('([^']+)'/", $this->file('routes/web.php'), $routes);
        $this->assertNotEmpty($routes[1]);
        foreach ($routes[1] as $uri) {
            $this->assertDoesNotMatchRegularExpression($static, $uri, "{$uri} would be answered by nginx, not the app");
        }
    }
    // ------------------------------------------------------------------ Vercel (free Hobby plan, Singapore)

    private function withoutComments(string $text): string
    {
        return (string) preg_replace('/^\s*#.*$/m', '', $text);
    }

    public function testVercelRunsInOneRegionSingapore(): void
    {
        $config = json_decode($this->file('vercel.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(['sin1'], $config['regions'], 'Singapore, and only one region: the Hobby plan allows no more');
    }

    /** The server's Traefik sends www.loveofmylife.love to the bare domain with a 301 (docker-stack.yml); Vercel does the same, so the search engines still see one site. */
    public function testVercelKeepsTheWwwToApexRedirect(): void
    {
        $config = json_decode($this->file('vercel.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $config['redirects']);
        $redirect = $config['redirects'][0];
        $this->assertSame([['type' => 'host', 'value' => 'www.loveofmylife.love']], $redirect['has']);
        $this->assertSame('https://loveofmylife.love/$1', $redirect['destination']);
        $this->assertTrue($redirect['permanent']);
        $this->assertStringContainsString('loveofmylife-www-redirect.redirectregex.permanent=true', $this->file('deploy/docker-stack.yml'), 'the server redirects the same way');
    }

    public function testTheVercelImageKeepsNothingInTheContainer(): void
    {
        $dockerfile = $this->file('Dockerfile.vercel');
        $this->assertDoesNotMatchRegularExpression('/^\s*HEALTHCHECK\b/mi', $dockerfile);
        $this->assertStringContainsString('pdo_pgsql', $dockerfile);
        $this->assertStringContainsString('EXPOSE 80', $dockerfile, 'Vercel sends traffic to port 80');
        $this->assertStringContainsString('COPY docker/nginx/vercel.conf', $dockerfile);
        $this->assertStringContainsString('COPY docker/vercel/entrypoint.sh /entrypoint.sh', $dockerfile);
        $this->assertMatchesRegularExpression('/SESSION_DRIVER=database/', $dockerfile, 'sessions in the database by default');
        $this->assertMatchesRegularExpression('/DB_CONNECTION=pgsql/', $dockerfile, 'never SQLite');
        $this->assertMatchesRegularExpression('/LOG_CHANNEL=stderr/', $dockerfile);
    }

    public function testTheVercelStartMigratesAndMakesTheAccountsThroughTheLockedBootstrap(): void
    {
        $entrypoint = $this->withoutComments($this->file('docker/vercel/entrypoint.sh'));
        $this->assertStringContainsString('APP_KEY', $entrypoint);
        $this->assertStringContainsString('php bin/vercel-bootstrap.php', $entrypoint);
        $this->assertLessThan(strpos($entrypoint, 'chown -R www-data:www-data storage'), strpos($entrypoint, 'php bin/vercel-bootstrap.php'), 'what it writes is handed to php-fpm');
        $this->assertLessThan(strpos($entrypoint, 'exec supervisord'), strpos($entrypoint, 'php bin/vercel-bootstrap.php'), 'before the site serves');
        $this->assertStringNotContainsString('naluz migrate', $entrypoint, 'only through the bootstrap, which takes the lock');
        $this->assertMatchesRegularExpression('/RUN_MIGRATIONS=true/', $this->file('Dockerfile.vercel'));
    }

    public function testTheVercelBootstrapRunsTheServersStartUpStepsOneContainerAtATime(): void
    {
        $script = $this->file('bin/vercel-bootstrap.php');
        $lock = strpos($script, 'pg_try_advisory_lock');
        $migrate = strpos($script, "\$run('naluz migrate')");
        $this->assertNotFalse($lock);
        $this->assertNotFalse($migrate);
        $this->assertLessThan($migrate, $lock, 'the lock is taken before anything runs');
        foreach (["'ADMIN' => 'bin/ensure-admin.php'", "'QA' => 'bin/ensure-qa.php'", 'RUN_MIGRATIONS', "getenv('DB_HOST')", 'pg_advisory_unlock'] as $part) {
            $this->assertStringContainsString($part, $script, $part);
        }
        // the same scripts the server runs at start
        $server = $this->file('deploy/entrypoint.sh');
        foreach (['php naluz migrate', 'php bin/ensure-admin.php', 'php bin/ensure-qa.php'] as $step) {
            $this->assertStringContainsString($step, $server);
        }
    }

    public function testTheDigitalOceanTokenNeverReachesVercel(): void
    {
        $this->assertMatchesRegularExpression('/^skip=" DO_AUTH_TOKEN /m', $this->file('bin/vercel-env-push.sh'));
        $this->assertDoesNotMatchRegularExpression('/^DO_AUTH_TOKEN=/m', $this->file('deploy/.env.vercel.example'));
    }

    public function testNginxOnVercelTakesTheVisitorFromTheLastForwardedAddress(): void
    {
        $nginx = $this->file('docker/nginx/vercel.conf');
        $this->assertStringContainsString('real_ip_header X-Forwarded-For;', $nginx);
        $this->assertStringContainsString('real_ip_recursive off;', $nginx, 'the last entry is the one Vercel adds: a forged header cannot choose it');
        $this->assertStringContainsString('set_real_ip_from 0.0.0.0/0;', $nginx);
        $this->assertStringContainsString('access_log /dev/stdout;', $nginx);
        // everything except the real_ip block is the server's file
        $strip = static fn (string $conf): string => (string) preg_replace('/^\s*(#.*|set_real_ip_from .*|real_ip_recursive .*)$\n?/m', '', $conf);
        $this->assertSame($strip($this->file('docker/nginx/default.conf')), $strip($nginx));
    }

    public function testVercelNeverUploadsSecretsOrTheBuildOnlyFiles(): void
    {
        $ignore = $this->file('.vercelignore');
        foreach (['.env', '.env.*', 'vendor', 'marketing', '.marketing-output', 'storage/database.sqlite', 'public/storage'] as $path) {
            $this->assertMatchesRegularExpression('/^' . preg_quote($path, '/') . '$/m', $ignore, $path);
        }
    }

    public function testTheVercelEnvironmentExampleUsesSupabaseThroughTheSessionPooler(): void
    {
        $example = $this->file('deploy/.env.vercel.example');
        $this->assertMatchesRegularExpression('/^SESSION_DRIVER=database$/m', $example);
        $this->assertMatchesRegularExpression('/^DB_CONNECTION=pgsql$/m', $example);
        $this->assertMatchesRegularExpression('/^DB_HOST=aws-N-ap-southeast-1\.pooler\.supabase\.com$/m', $example, 'the pooler, in Singapore');
        $this->assertMatchesRegularExpression('/^DB_PORT=5432$/m', $example, 'session mode, not the transaction pooler (6543)');
        $this->assertMatchesRegularExpression('/^DB_USERNAME=postgres\.<project ref>$/m', $example);
        $this->assertMatchesRegularExpression('/^DB_PASSWORD=$/m', $example, 'no secret in the example');
        $this->assertDoesNotMatchRegularExpression('/^(ADMIN_PASSWORD|QA_PASSWORD)=./m', $example);
    }

    public function testTheEnvironmentPushRefusesWhatCannotWorkOnVercel(): void
    {
        $script = $this->file('bin/vercel-env-push.sh');
        foreach (['DB_CONNECTION must be pgsql', 'doadmin or postgres', 'db.*.supabase.co', 'port 6543', 'SESSION_DRIVER must be database', 'outside the repository'] as $guard) {
            $this->assertStringContainsString($guard, $script, $guard);
        }
    }
}
