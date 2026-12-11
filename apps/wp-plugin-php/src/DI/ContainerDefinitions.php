<?php
declare(strict_types=1);

namespace Baywall\Core\DI;

use Baywall\Core\Application\Port\AccessTokenExpirationProvider;
use Baywall\Core\Application\Port\Clock;
use Baywall\Core\Application\Port\Environment;
use Baywall\Core\Application\Port\CookieWriter;
use Baywall\Core\Application\Port\AccessTokenRequestProvider;
use Baywall\Core\Application\Port\AccessTokenCookieProvider;
use Baywall\Core\Application\Port\AdminNotificationService;
use Baywall\Core\Application\Port\AppContractClientFactory;
use Baywall\Core\Application\Port\CrawlFailureNotificationMessageProvider;
use Baywall\Core\Application\Port\ReorgRollbackExhaustedNotificationMessageProvider;
use Baywall\Core\Application\Repository\Erc4361NonceRepository;
use Baywall\Core\Application\Repository\InstalledPluginVersionRepository;
use Baywall\Core\Application\Repository\JwtSecretKeyRepository;
use Baywall\Core\Application\Repository\LogRepository;
use Baywall\Core\Application\Repository\PurgeOnUninstallRepository;
use Baywall\Core\Application\Repository\SctaUrlRepository;
use Baywall\Core\Application\Repository\ThemeSettingRepository;
use Baywall\Core\Application\Port\Erc4361NonceGenerator;
use Baywall\Core\Application\Port\Erc4361PropertyProvider;
use Baywall\Core\Application\Port\GraphQLConfigProvider;
use Baywall\Core\Application\Port\HomeUrlProvider;
use Baywall\Core\Application\Port\InvoiceTokenCookieProvider;
use Baywall\Core\Application\Port\JwtAlgorithmProvider;
use Baywall\Core\Application\Port\JwtService;
use Baywall\Core\Application\Port\LockService;
use Baywall\Core\Application\Port\LogQueryService;
use Baywall\Core\Application\Port\NativeTokenProvider;
use Baywall\Core\Application\Port\PaidContentAnalyzer;
use Baywall\Core\Application\Port\PluginAutoUpdateStateProvider;
use Baywall\Core\Application\Port\PluginDeactivationService;
use Baywall\Core\Application\Port\PluginMigrationService;
use Baywall\Core\Application\Port\PluginCompatibilityChecker;
use Baywall\Core\Application\Port\PluginTeardownService;
use Baywall\Core\Application\Port\RefreshTokenCookieProvider;
use Baywall\Core\Application\Port\SalesHistoryQueryService;
use Baywall\Core\Application\Port\SellerWalletChangeNotificationMessageProvider;
use Baywall\Core\Application\Port\SupportedVersionConstraintsProvider;
use Baywall\Core\Application\Port\TransactionService;
use Baywall\Core\Application\Port\TokenClientFactory;
use Baywall\Core\Application\Port\UserAccessProvider;
use Baywall\Core\Domain\Repository\AppContractRepository;
use Baywall\Core\Domain\Repository\ChainRepository;
use Baywall\Core\Domain\Repository\CrawledBlockRepository;
use Baywall\Core\Domain\Repository\InvoiceRepository;
use Baywall\Core\Domain\Repository\InvoiceTokenRepository;
use Baywall\Core\Application\Repository\NetworkCategoryRepository;
use Baywall\Core\Domain\Repository\OracleRepository;
use Baywall\Core\Domain\Repository\PausedRepository;
use Baywall\Core\Domain\Repository\PostRepository;
use Baywall\Core\Domain\Repository\RefreshTokenRepository;
use Baywall\Core\Domain\Repository\SellerRepository;
use Baywall\Core\Domain\Repository\ServerSignerRepository;
use Baywall\Core\Domain\Repository\TokenRepository;
use Baywall\Core\Application\Repository\UnlockPaywallTransferEventRepository;
use Baywall\Core\Domain\Service\AppContractDataProvider;
use Baywall\Core\Domain\Service\BlockchainService;
use Baywall\Core\Domain\Service\CookieNameProvider;
use Baywall\Core\Domain\Service\InvoiceTokenGenerator;
use Baywall\Core\Domain\Service\OracleService;
use Baywall\Core\Domain\Service\PluginInfoProvider;
use Baywall\Core\Domain\Service\RateProvider;
use Baywall\Core\Domain\Service\RefreshTokenService;
use Baywall\Core\Domain\Service\MinimumSupportedVersionChecker;
use Baywall\Core\Domain\Service\SiteUrlChecker;
use Baywall\Core\Infrastructure\Cache\AppManifestCache;
use Baywall\Core\Infrastructure\Cache\OracleRateCache;
use Baywall\Core\Infrastructure\Cookie\CookieWriterImpl;
use Baywall\Core\Infrastructure\JWT\JwtServiceImpl;
use Baywall\Core\Infrastructure\System\SystemClock;
use Baywall\Core\Infrastructure\Util\NamespaceParser;
use Baywall\Core\Infrastructure\Content\PaidContentAnalyzerImpl;
use Baywall\Core\Infrastructure\WordPress\Database\Migration\MigrationLocator;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpAppContractRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpChainRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpCrawledBlockRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpInvoiceRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpLogRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpOracleRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpPostRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpTokenRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpUnlockPaywallTransferEventRepository;
use Baywall\Core\Application\Logging\AppLogService;
use Baywall\Core\Application\Logging\AuditLogService;
use Baywall\Core\Application\Logging\ErrorLogWriter;
use Baywall\Core\Infrastructure\Logging\ErrorLogFormatter;
use Baywall\Core\Infrastructure\Logging\ErrorLogWriterImpl;
use Baywall\Core\Infrastructure\Logging\LogMessageTruncator;
use Baywall\Core\Infrastructure\WordPress\Logging\WpAppLogService;
use Baywall\Core\Infrastructure\WordPress\Logging\WpAuditLogService;
use Baywall\Core\Application\Logging\AppLogLevelRepository;
use Baywall\Core\Infrastructure\Web3\Factory\AppContractClientFactoryImpl;
use Baywall\Core\Infrastructure\Web3\Factory\TokenClientFactoryImpl;
use Baywall\Core\Infrastructure\Web3\Client\HttpGetTransport;
use Baywall\Core\Infrastructure\Web3\Client\HttpStreamGetTransport;
use Baywall\Core\Infrastructure\Web3\Service\AppContractDataProviderImpl;
use Baywall\Core\Infrastructure\Web3\Service\AppManifestFetchService;
use Baywall\Core\Infrastructure\Web3\Service\AppManifestFetchServiceImpl;
use Baywall\Core\Infrastructure\Web3\Service\BlockchainServiceImpl;
use Baywall\Core\Infrastructure\Web3\Service\EnsService;
use Baywall\Core\Infrastructure\Web3\Service\NativeTokenService;
use Baywall\Core\Infrastructure\Web3\Service\OracleServiceImpl;
use Baywall\Core\Infrastructure\Web3\Service\RateProviderImpl;
use Baywall\Core\Infrastructure\WordPress\Cache\WpAppManifestCache;
use Baywall\Core\Infrastructure\WordPress\Cache\WpOracleRateCache;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpErc4361NonceRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpInvoiceTokenRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpNetworkCategoryRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpRefreshTokenRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpSellerRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpServerSignerRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpInstalledPluginVersionRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpPausedRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpPurgeOnUninstallRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpSctaUrlRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpThemeSettingRepository;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpAppLogLevelRepository;
use Baywall\Core\Infrastructure\WordPress\Auth\WpAccessTokenExpirationProvider;
use Baywall\Core\Infrastructure\WordPress\Cookie\WpAccessTokenCookieProvider;
use Baywall\Core\Infrastructure\WordPress\Cookie\WpCookieNameProvider;
use Baywall\Core\Infrastructure\WordPress\Auth\WpAccessTokenRequestProvider;
use Baywall\Core\Infrastructure\WordPress\Constant\WpConfig;
use Baywall\Core\Infrastructure\WordPress\Service\WordPressPropertyProvider;
use Baywall\Core\Infrastructure\WordPress\Service\WpEnvironment;
use Baywall\Core\Infrastructure\WordPress\Service\WpAdminNotificationService;
use Baywall\Core\Infrastructure\WordPress\Service\WpAppManifestFetcher;
use Baywall\Core\Infrastructure\WordPress\Service\WpCachedAppManifestFetchService;
use Baywall\Core\Infrastructure\WordPress\Service\WpCrawlFailureNotificationMessageProvider;
use Baywall\Core\Infrastructure\WordPress\Service\WpReorgRollbackExhaustedNotificationMessageProvider;
use Baywall\Core\Infrastructure\WordPress\Service\WpSellerWalletChangeNotificationMessageProvider;
use Baywall\Core\Infrastructure\WordPress\Auth\WpErc4361NonceGenerator;
use Baywall\Core\Infrastructure\WordPress\Auth\WpErc4361PropertyProvider;
use Baywall\Core\Infrastructure\GraphQL\WpGraphQLConfigProvider;
use Baywall\Core\Infrastructure\WordPress\Cookie\WpInvoiceTokenCookieProvider;
use Baywall\Core\Infrastructure\WordPress\Service\WpInvoiceTokenGenerator;
use Baywall\Core\Infrastructure\WordPress\Auth\WpJwtAlgorithmProvider;
use Baywall\Core\Infrastructure\WordPress\Database\Repository\WpJwtSecretKeyRepository;
use Baywall\Core\Infrastructure\WordPress\Service\WpLockService;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginAssetUrlProvider;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginAutoUpdateStateProvider;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginDeactivationService;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginInfoProvider;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginPackageChecksumVerifier;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginUpdateChecker;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginMigrationService;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginCompatibilityChecker;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpSupportedVersionConstraintsProvider;
use Baywall\Core\Infrastructure\WordPress\Plugin\WpPluginTeardownService;
use Baywall\Core\Infrastructure\WordPress\Cookie\WpRefreshTokenCookieProvider;
use Baywall\Core\Infrastructure\WordPress\Service\WpRefreshTokenService;
use Baywall\Core\Infrastructure\WordPress\Service\WpMinimumSupportedVersionChecker;
use Baywall\Core\Infrastructure\WordPress\Service\WpSiteUrlChecker;
use Baywall\Core\Infrastructure\WordPress\Query\WpUserAccessProvider;
use Baywall\Core\Infrastructure\WordPress\Query\WpLogQueryService;
use Baywall\Core\Infrastructure\WordPress\Query\WpSalesHistoryQueryService;
use Baywall\Core\Infrastructure\WordPress\Service\WpTransactionService;
use Baywall\Core\Presentation\GraphQL\RootValue;
use Baywall\Core\Presentation\GraphQL\Resolvers\Resolver;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveChain;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveChains;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveIssueAccessTokenByErc4361Signature;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveIssueErc4361Message;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveIssueInvoiceV2;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveIsTransactionSuspended;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveLogs;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveNativeToken;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveNetworkCategories;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveNetworkCategory;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveOracle;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveOracles;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolvePayableTokens;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolvePaused;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolvePost;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolvePurgeOnUninstall;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSalesHistories;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSalesHistoriesCount;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSaveChain;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSaveOracle;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSaveSeller;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSaveSiteSettings;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSaveToken;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSctaUrl;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSeller;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSellingContent;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSellingPrice;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveIsPluginVersionTooLow;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveServerSigner;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveSiteUrlChangedSinceInstall;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveThemeSetting;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveToken;
use Baywall\Core\Presentation\GraphQL\Resolvers\ResolveTokens;
use Psr\Container\ContainerInterface;
use wpdb;

use function DI\autowire;
use function DI\get;

final class ContainerDefinitions {
	/** @return array<string, mixed> */
	public static function getDefinitions(): array {
		return array(
			wpdb::class                                    => fn() => $GLOBALS['wpdb'],

			// TableGateway
			// ChainTable::class => autowire(),

			// Repository
			AppContractRepository::class                   => autowire( WpAppContractRepository::class ),
			CrawledBlockRepository::class                  => autowire( WpCrawledBlockRepository::class ),
			ChainRepository::class                         => autowire( WpChainRepository::class ),
			InvoiceRepository::class                       => autowire( WpInvoiceRepository::class ),
			NetworkCategoryRepository::class               => autowire( WpNetworkCategoryRepository::class ),
			OracleRepository::class                        => autowire( WpOracleRepository::class ),
			PostRepository::class                          => autowire( WpPostRepository::class ),
			ServerSignerRepository::class                  => autowire( WpServerSignerRepository::class ),
			TokenRepository::class                         => autowire( WpTokenRepository::class ),
			SellerRepository::class                        => autowire( WpSellerRepository::class ),
			RefreshTokenRepository::class                  => autowire( WpRefreshTokenRepository::class ),
			InvoiceTokenRepository::class                  => autowire( WpInvoiceTokenRepository::class ),
			Erc4361NonceRepository::class                  => autowire( WpErc4361NonceRepository::class ),
			PausedRepository::class                        => autowire( WpPausedRepository::class ),
			SctaUrlRepository::class                       => autowire( WpSctaUrlRepository::class ),
			ThemeSettingRepository::class                  => autowire( WpThemeSettingRepository::class ),
			PurgeOnUninstallRepository::class              => autowire( WpPurgeOnUninstallRepository::class ),
			JwtSecretKeyRepository::class                  => autowire( WpJwtSecretKeyRepository::class ),
			LogRepository::class                           => autowire( WpLogRepository::class ),
			UnlockPaywallTransferEventRepository::class    => autowire( WpUnlockPaywallTransferEventRepository::class ),
			InstalledPluginVersionRepository::class        => autowire( WpInstalledPluginVersionRepository::class ),
			ReorgRollbackExhaustedNotificationMessageProvider::class => autowire( WpReorgRollbackExhaustedNotificationMessageProvider::class ),

			// Service
			Clock::class                                   => autowire( SystemClock::class ),
			Environment::class                             => autowire( WpEnvironment::class ),
			CookieWriter::class                            => autowire( CookieWriterImpl::class ),
			RateProvider::class                            => get( RateProviderImpl::class ),
			UserAccessProvider::class                      => autowire( WpUserAccessProvider::class ),
			PaidContentAnalyzer::class                     => autowire( PaidContentAnalyzerImpl::class ),
			AppContractDataProvider::class                 => autowire( AppContractDataProviderImpl::class ),
			AppContractClientFactory::class                => autowire( AppContractClientFactoryImpl::class ),
			HomeUrlProvider::class                         => autowire( WordPressPropertyProvider::class ),
			NativeTokenProvider::class                     => autowire( NativeTokenService::class ),
			TokenClientFactory::class                      => autowire( TokenClientFactoryImpl::class ),
			OracleService::class                           => autowire( OracleServiceImpl::class ),
			BlockchainService::class                       => autowire( BlockchainServiceImpl::class ),
			EnsService::class                              => autowire(),
			AppManifestFetchService::class                 => autowire( WpCachedAppManifestFetchService::class ),
			AppManifestFetchServiceImpl::class             => autowire(),
			HttpGetTransport::class                        => autowire( HttpStreamGetTransport::class ),
			TransactionService::class                      => autowire( WpTransactionService::class ),
			LockService::class                             => autowire( WpLockService::class ),
			SalesHistoryQueryService::class                => autowire( WpSalesHistoryQueryService::class ),
			LogQueryService::class                         => autowire( WpLogQueryService::class ),
			JwtAlgorithmProvider::class                    => autowire( WpJwtAlgorithmProvider::class ),
			JwtService::class                              => autowire( JwtServiceImpl::class ),
			AccessTokenExpirationProvider::class           => autowire( WpAccessTokenExpirationProvider::class ),
			AccessTokenRequestProvider::class              => autowire( WpAccessTokenRequestProvider::class ),
			CookieNameProvider::class                      => autowire( WpCookieNameProvider::class ),
			AccessTokenCookieProvider::class               => autowire( WpAccessTokenCookieProvider::class ),
			RefreshTokenCookieProvider::class              => autowire( WpRefreshTokenCookieProvider::class ),
			InvoiceTokenCookieProvider::class              => autowire( WpInvoiceTokenCookieProvider::class ),
			RefreshTokenService::class                     => autowire( WpRefreshTokenService::class ),
			InvoiceTokenGenerator::class                   => autowire( WpInvoiceTokenGenerator::class ),
			Erc4361PropertyProvider::class                 => autowire( WpErc4361PropertyProvider::class ),
			Erc4361NonceGenerator::class                   => autowire( WpErc4361NonceGenerator::class ),
			GraphQLConfigProvider::class                   => autowire( WpGraphQLConfigProvider::class ),
			SiteUrlChecker::class                          => autowire( WpSiteUrlChecker::class ),
			MinimumSupportedVersionChecker::class          => autowire( WpMinimumSupportedVersionChecker::class ),
			PluginDeactivationService::class               => autowire( WpPluginDeactivationService::class ),
			PluginAutoUpdateStateProvider::class           => autowire( WpPluginAutoUpdateStateProvider::class ),
			PluginInfoProvider::class                      => autowire( WpPluginInfoProvider::class ),
			WpPluginAssetUrlProvider::class                => autowire(),
			PluginMigrationService::class                  => autowire( WpPluginMigrationService::class ),
			PluginCompatibilityChecker::class              => autowire( WpPluginCompatibilityChecker::class ),
			PluginTeardownService::class                   => autowire( WpPluginTeardownService::class ),
			SupportedVersionConstraintsProvider::class     => autowire( WpSupportedVersionConstraintsProvider::class )
				->constructorParameter( 'wp_versions_json_path', WpConfig::WP_VERSIONS_JSON_PATH )
				->constructorParameter( 'php_versions_json_path', WpConfig::PHP_VERSIONS_JSON_PATH ),
			AdminNotificationService::class                => autowire( WpAdminNotificationService::class ),
			CrawlFailureNotificationMessageProvider::class => autowire( WpCrawlFailureNotificationMessageProvider::class ),
			SellerWalletChangeNotificationMessageProvider::class => autowire( WpSellerWalletChangeNotificationMessageProvider::class ),

			// Presentation
			RootValue::class                               => function ( ContainerInterface $container ) {
				/** @var array<string, \Closure(): Resolver> フィールド名 → resolver 生成 closure の対応表 */
				$resolvers = array(
					// 非公開
					'chain'                              => fn() => $container->get( ResolveChain::class ),
					'oracle'                             => fn() => $container->get( ResolveOracle::class ),
					'networkCategory'                    => fn() => $container->get( ResolveNetworkCategory::class ),
					'sellingContent'                     => fn() => $container->get( ResolveSellingContent::class ),
					'sellingPrice'                       => fn() => $container->get( ResolveSellingPrice::class ),
					'token'                              => fn() => $container->get( ResolveToken::class ),

					// Query
					'chains'                             => fn() => $container->get( ResolveChains::class ),
					'networkCategories'                  => fn() => $container->get( ResolveNetworkCategories::class ),
					'oracles'                            => fn() => $container->get( ResolveOracles::class ),
					'payableTokens'                      => fn() => $container->get( ResolvePayableTokens::class ),
					'post'                               => fn() => $container->get( ResolvePost::class ),
					'salesHistories'                     => fn() => $container->get( ResolveSalesHistories::class ),
					'salesHistoriesCount'                => fn() => $container->get( ResolveSalesHistoriesCount::class ),
					'seller'                             => fn() => $container->get( ResolveSeller::class ),
					'serverSigner'                       => fn() => $container->get( ResolveServerSigner::class ),
					'tokens'                             => fn() => $container->get( ResolveTokens::class ),
					'nativeToken'                        => fn() => $container->get( ResolveNativeToken::class ),
					'paused'                             => fn() => $container->get( ResolvePaused::class ),
					'sctaUrl'                            => fn() => $container->get( ResolveSctaUrl::class ),
					'themeSetting'                       => fn() => $container->get( ResolveThemeSetting::class ),
					'purgeOnUninstall'                   => fn() => $container->get( ResolvePurgeOnUninstall::class ),
					'siteUrlChangedSinceInstall'         => fn() => $container->get( ResolveSiteUrlChangedSinceInstall::class ),
					'isPluginVersionTooLow'              => fn() => $container->get( ResolveIsPluginVersionTooLow::class ),
					'isTransactionSuspended'             => fn() => $container->get( ResolveIsTransactionSuspended::class ),
					'logs'                               => fn() => $container->get( ResolveLogs::class ),

					// Mutation
					'issueInvoiceV2'                     => fn() => $container->get( ResolveIssueInvoiceV2::class ),
					'issueErc4361Message'                => fn() => $container->get( ResolveIssueErc4361Message::class ),
					'issueAccessTokenByErc4361Signature' => fn() => $container->get( ResolveIssueAccessTokenByErc4361Signature::class ),
					'saveChain'                          => fn() => $container->get( ResolveSaveChain::class ),
					'saveOracle'                         => fn() => $container->get( ResolveSaveOracle::class ),
					'saveSeller'                         => fn() => $container->get( ResolveSaveSeller::class ),
					'saveSiteSettings'                   => fn() => $container->get( ResolveSaveSiteSettings::class ),
					'saveToken'                          => fn() => $container->get( ResolveSaveToken::class ),
				);
				return new RootValue( $resolvers, $container->get( AppLogService::class ) );
			},

			// プラグイン自動アップデートチェック用
			WpAppManifestFetcher::class                    => autowire(),
			WpPluginUpdateChecker::class                   => autowire(),
			WpPluginPackageChecksumVerifier::class         => autowire(),

			// Migration
			MigrationLocator::class                        => fn( ContainerInterface $c ) => new MigrationLocator(
				$c->get( NamespaceParser::class ),
				fn( string $class_name ) => $c->get( $class_name )
			),

			// Cache
			OracleRateCache::class                         => autowire( WpOracleRateCache::class ),
			AppManifestCache::class                        => autowire( WpAppManifestCache::class ),

			// Logging
			AppLogService::class                           => autowire( WpAppLogService::class ),
			AuditLogService::class                         => autowire( WpAuditLogService::class ),
			ErrorLogFormatter::class                       => autowire(),
			ErrorLogWriter::class                          => autowire( ErrorLogWriterImpl::class ),
			AppLogLevelRepository::class                   => autowire( WpAppLogLevelRepository::class ),
			LogMessageTruncator::class                     => autowire(),
		);
	}
}
