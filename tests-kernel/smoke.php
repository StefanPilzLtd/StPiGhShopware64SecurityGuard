<?php declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\Routing\RequestTransformerInterface;
use Shopware\Core\Checkout\Cart\Price\Struct\CartPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

$checks = [];
function ensure02(bool $test, string $label): void {
    global $checks;
    $checks[] = ['check' => $label, 'passed' => $test];
    if (!$test) { throw new RuntimeException('Failed kernel check: ' . $label); }
}
function http02(string $path, string $method = 'GET', array $body = [], ?string $token = null): Response {
    global $kernel, $accessKey;
    $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SW_ACCESS_KEY' => $accessKey, 'REMOTE_ADDR' => '198.51.100.10'];
    $server['HTTP_SW_CONTEXT_TOKEN'] = $token ?? Uuid::randomHex();
    $request = Request::create('https://shop.example.test' . $path, $method, [], [], [], $server, $body ? json_encode($body) : null);
    $request = $kernel->getContainer()->get(RequestTransformerInterface::class)->transform($request);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    return $response;
}
function adminHttp02(string $path, string $method, array $body, ?string $bearer = null): Response {
    global $kernel;
    $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => '198.51.100.10'];
    if ($bearer !== null) { $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $bearer; }
    $request = Request::create('https://shop.example.test' . $path, $method, [], [], [], $server, json_encode($body));
    $request = $kernel->getContainer()->get(RequestTransformerInterface::class)->transform($request);
    $response = $kernel->handle($request); $kernel->terminate($request, $response);
    return $response;
}
try {
    $installed = $project . '/custom/plugins/StPiGhShopware64SecurityGuard';
    ensure02(!is_link($installed) && realpath((new ReflectionClass(StPiGh\Shopware64SecurityGuard\StPiGhShopware64SecurityGuard::class))->getFileName()) === realpath($installed . '/src/StPiGhShopware64SecurityGuard.php'), 'Plugin loaded from actual extracted upload package directory');
    $channel = $connection->fetchAssociative('SELECT LOWER(HEX(id)) AS id, access_key FROM sales_channel WHERE active = 1 ORDER BY created_at DESC LIMIT 1');
    $channelId = $channel['id']; $accessKey = $channel['access_key'];
    $country = $connection->fetchOne('SELECT LOWER(HEX(id)) FROM country WHERE active = 1 LIMIT 1');
    $salutation = $connection->fetchOne('SELECT LOWER(HEX(id)) FROM salutation LIMIT 1');
    $group = $connection->fetchOne('SELECT LOWER(HEX(id)) FROM customer_group LIMIT 1');
    $invoice = 'Shopware\\Core\\Checkout\\Payment\\Cart\\PaymentHandler\\InvoicePayment';
    $payment = $connection->fetchOne('SELECT LOWER(HEX(id)) FROM payment_method WHERE handler_identifier = ?', [$invoice]);
    if (!$payment) { throw new RuntimeException('Local offline invoice payment method missing'); }
    $system = Context::createDefaultContext();
    $config = $kernel->getContainer()->get('Shopware\Core\System\SystemConfig\SystemConfigService');
    $config->set('core.loginRegistration.invalidateSessionOnLogOut', false);
    $config->set('StPiGhShopware64SecurityGuard.config.lockExtensionChanges', false);
    $config->set('Sw64SecurityGuard.config.allowedHosts', 'legacy.example.test');
    $renamedSettings = new StPiGh\Shopware64SecurityGuard\Security\Settings($config);
    ensure02($renamedSettings->allowedHosts() === 'legacy.example.test', 'Renamed plugin reads persisted legacy settings when the new value is absent');
    $config->delete('Sw64SecurityGuard.config.allowedHosts');
    $password = 'SyntheticFixtureOnly_02';
    $customers = [];
    foreach (['owner', 'other', 'guest'] as $name) {
        $id = Uuid::randomHex(); $address = Uuid::randomHex();
        $email = $name . '-' . substr($id, 0, 8) . '@example.invalid';
        $kernel->getContainer()->get('customer.repository')->create([[
            'id' => $id, 'salesChannelId' => $channelId, 'groupId' => $group, 'email' => $email, 'password' => $password,
            'firstName' => 'Synthetic', 'lastName' => 'Fixture', 'salutationId' => $salutation, 'customerNumber' => $id,
            'defaultPaymentMethodId' => $payment, 'guest' => $name === 'guest', 'active' => true,
            'defaultBillingAddress' => ['id' => $address, 'firstName' => 'Synthetic', 'lastName' => 'Fixture', 'street' => 'Fixture street 1', 'zipcode' => '12345', 'city' => 'Fixture city', 'countryId' => $country, 'salutationId' => $salutation],
            'defaultShippingAddressId' => $address,
        ]], $system);
        $customers[$name] = ['id' => $id, 'email' => $email];
    }
    $state = $connection->fetchOne("SELECT LOWER(HEX(s.id)) FROM state_machine_state s INNER JOIN state_machine m ON m.id=s.state_machine_id WHERE m.technical_name='order.state' AND s.technical_name='open'");
    $transactionState = $connection->fetchOne("SELECT LOWER(HEX(s.id)) FROM state_machine_state s INNER JOIN state_machine m ON m.id=s.state_machine_id WHERE m.technical_name='order_transaction.state' AND s.technical_name='open'");
    $orders = [];
    foreach (['owner', 'guest'] as $name) {
        $id = Uuid::randomHex(); $address = Uuid::randomHex(); $link = Uuid::randomHex();
        $kernel->getContainer()->get('order.repository')->create([[
            'id' => $id, 'orderNumber' => $id, 'orderDateTime' => date(Defaults::STORAGE_DATE_TIME_FORMAT),
            'salesChannelId' => $channelId, 'currencyId' => Defaults::CURRENCY, 'currencyFactor' => 1, 'languageId' => Defaults::LANGUAGE_SYSTEM,
            'stateId' => $state, 'deepLinkCode' => $link,
            'price' => new CartPrice(10, 10, 10, new CalculatedTaxCollection(), new TaxRuleCollection(), CartPrice::TAX_STATE_NET),
            'shippingCosts' => new CalculatedPrice(0, 0, new CalculatedTaxCollection(), new TaxRuleCollection()),
            'billingAddressId' => $address,
            'addresses' => [['id' => $address, 'firstName' => 'Synthetic', 'lastName' => 'Fixture', 'street' => 'Fixture street 1', 'zipcode' => '12345', 'city' => 'Fixture city', 'countryId' => $country, 'salutationId' => $salutation]],
            'orderCustomer' => ['customerId' => $customers[$name]['id'], 'email' => $customers[$name]['email'], 'firstName' => 'Synthetic', 'lastName' => 'Fixture', 'salutationId' => $salutation],
            'transactions' => [['paymentMethodId' => $payment, 'stateId' => $transactionState, 'amount' => ['unitPrice' => 10, 'totalPrice' => 10, 'quantity' => 1, 'calculatedTaxes' => [], 'taxRules' => []]]],
        ]], $system);
        $orders[$name] = ['id' => $id, 'link' => $link];
    }
    ensure02(true, 'Two customers and guest, two real DAL orders with offline invoice payment seeded');
    $login = http02('/store-api/account/login', 'POST', ['username' => $customers['owner']['email'], 'password' => $password]);
    $loginData = json_decode($login->getContent(), true);
    $ownerToken = $loginData['contextToken'] ?? $login->headers->get('sw-context-token');
    if ($login->getStatusCode() !== 200) { echo json_encode(['login_status' => $login->getStatusCode(), 'errors' => $loginData['errors'] ?? []]) . PHP_EOL; }
    ensure02($login->getStatusCode() === 200 && is_string($ownerToken), 'Normal customer login works');
    $response = http02('/store-api/order', 'POST', ['limit' => 10], $ownerToken);
    ensure02($response->getStatusCode() === 200 && strpos($response->getContent(), $orders['owner']['id']) !== false, 'Authenticated owner can read their order');
    $otherLogin = http02('/store-api/account/login', 'POST', ['username' => $customers['other']['email'], 'password' => $password]);
    $otherData = json_decode($otherLogin->getContent(), true);
    $otherToken = $otherData['contextToken'] ?? $otherLogin->headers->get('sw-context-token');
    $response = http02('/store-api/order', 'POST', ['ids' => [$orders['owner']['id']]], $otherToken);
    ensure02($response->getStatusCode() === 200 && strpos($response->getContent(), $orders['owner']['id']) === false, 'Other authenticated customer cannot read foreign order');
    $response = http02('/store-api/order', 'POST', ['filter' => [['type' => 'contains', 'field' => 'deepLinkCode', 'value' => 'fixture']]]);
    ensure02($response->getStatusCode() === 403, 'Anonymous non-equality order filter rejected at real endpoint');
    $response = http02('/store-api/order', 'POST', ['filter' => [['type' => 'equals', 'field' => 'deepLinkCode', 'value' => $orders['guest']['link']]], 'email' => $customers['guest']['email'], 'zipcode' => '12345']);
    ensure02($response->getStatusCode() === 200 && strpos($response->getContent(), $orders['guest']['id']) !== false, 'Exact guest link plus guest credentials still reads own guest order');
    $response = http02('/store-api/handle-payment', 'POST', ['orderId' => $orders['owner']['id']], $otherToken);
    ensure02($response->getStatusCode() === 403, 'Foreign customer payment initiation rejected at real endpoint');
    $response = http02('/store-api/handle-payment', 'POST', ['orderId' => $orders['owner']['id']], $ownerToken);
    ensure02($response->getStatusCode() === 200, 'Owner payment initiation still works with offline invoice handler');
    $response = http02('/store-api/handle-payment', 'POST', ['orderId' => $orders['guest']['id'], 'deepLinkCode' => $orders['guest']['link'], 'email' => $customers['guest']['email'], 'zipcode' => '12345']);
    ensure02($response->getStatusCode() === 200, 'Verified guest payment initiation still works with offline invoice handler');

    $documentId = Uuid::randomHex(); $documentLink = Uuid::randomHex();
    $documentType = $connection->fetchOne("SELECT LOWER(HEX(id)) FROM document_type WHERE technical_name='invoice'");
    $kernel->getContainer()->get('document.repository')->create([['id' => $documentId, 'documentTypeId' => $documentType, 'fileType' => 'pdf', 'orderId' => $orders['owner']['id'], 'config' => ['displayInCustomerAccount' => true], 'sent' => true, 'static' => true, 'deepLinkCode' => $documentLink]], $system);
    $response = http02('/store-api/document/download/' . $documentId . '/' . $documentLink, 'GET', [], $otherToken);
    ensure02($response->getStatusCode() === 403, 'Foreign document download rejected despite known document link');
    $access = new StPiGh\Shopware64SecurityGuard\Security\OrderAccess($connection);
    $factory = $kernel->getContainer()->get(SalesChannelContextFactory::class);
    $ownerContext = $factory->create('fixture-document-owner', $channelId, ['customerId' => $customers['owner']['id']]);
    $access->assertDocument($documentId, $documentLink, Request::create('/'), $ownerContext);
    ensure02(true, 'Actual persisted document ownership authorizes its owner');
    $request = Request::create('/account/order/document/' . $documentId . '/' . $documentLink);
    $request->attributes->add(['_route' => 'frontend.account.order.single.document', 'documentId' => $documentId, 'deepLinkCode' => $documentLink, Shopware\Core\PlatformRequest::ATTRIBUTE_SALES_CHANNEL_CONTEXT_OBJECT => $factory->create('fixture-document-other', $channelId, ['customerId' => $customers['other']['id']])]);
    $blocked = false;
    try { (new StPiGh\Shopware64SecurityGuard\Subscriber\LegacyDocumentSubscriber($access))->onController(new Symfony\Component\HttpKernel\Event\ControllerEvent($kernel, static function (): void {}, $request, Symfony\Component\HttpKernel\HttpKernelInterface::MASTER_REQUEST)); } catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) { $blocked = true; }
    ensure02($blocked, 'Legacy Storefront document path rejects foreign owner before page loader');

    $response = http02('/store-api/account/customer', 'GET', [], $ownerToken);
    ensure02($response->getStatusCode() === 200, 'Old customer token authenticated before logout');
    $response = http02('/store-api/account/logout', 'POST', [], $ownerToken);
    ensure02($response->getStatusCode() === 200, 'Store API logout works with legacy retain-session configuration');
    $response = http02('/store-api/account/customer', 'GET', [], $ownerToken);
    ensure02($response->getStatusCode() !== 200, 'Old token cannot access customer data after actual Store API logout');
    $response = http02('/admin');
    ensure02($response->getStatusCode() === 200 && strpos($response->getContent(), '__sw64BridgeGuard') !== false, 'Actual Administration HTML includes bridge guard before core scripts');

    $twig = $kernel->getContainer()->get('twig');
    ensure02($twig instanceof StPiGh\Shopware64SecurityGuard\Twig\GuardedTwigEnvironment, 'Actual kernel uses checked Shopware Twig attribute access');
    $blocked = false;
    try { $twig->createTemplate('{{ context.scope("system", "strtoupper") }}')->render(['context' => $system]); } catch (Twig\Sandbox\SecurityError $e) { $blocked = true; }
    ensure02($blocked, 'Actual Shopware Twig blocks context callback execution');
    $flag = "fixture' . strtoupper('marker') . 'flag";
    Shopware\Core\Framework\Feature::registerFeature($flag);
    ensure02($twig->createTemplate('{% sw_silent_feature_call "' . $flag . '" %}ordinary content{% endsw_silent_feature_call %}')->render([]) === 'ordinary content', 'Feature tag safely compiles hostile flag as literal in actual Shopware Twig');

    $roleId = Uuid::randomHex(); $editorId = Uuid::randomHex();
    $editorName = 'fixture-editor-' . substr($editorId, 0, 8);
    $locale = $connection->fetchOne("SELECT LOWER(HEX(locale_id)) FROM `user` WHERE username='admin'");
    $kernel->getContainer()->get('acl_role.repository')->create([['id' => $roleId, 'name' => 'Synthetic restricted editor', 'privileges' => ['product:create', 'product:read', 'system_config:create', 'system_config:update', 'system_config:delete']]], $system);
    $kernel->getContainer()->get('user.repository')->create([['id' => $editorId, 'username' => $editorName, 'firstName' => 'Synthetic', 'lastName' => 'Editor', 'email' => $editorName . '@example.invalid', 'password' => $password, 'localeId' => $locale, 'admin' => false, 'aclRoles' => [['id' => $roleId]]]], $system);
    // Legacy 6.4 rejects tokens issued in the exact second of a password change.
    usleep(1100000);
    $editorLogin = adminHttp02('/api/oauth/token', 'POST', ['grant_type' => 'password', 'client_id' => 'administration', 'username' => $editorName, 'password' => $password]);
    $editorData = json_decode($editorLogin->getContent(), true);
    ensure02($editorLogin->getStatusCode() === 200 && isset($editorData['access_token']), 'Restricted editor fixture receives valid normal OAuth token');
    $editorBearer = $editorData['access_token'];
    $response = adminHttp02('/api/_action/clone/product/' . Uuid::randomHex(), 'POST', [], $editorBearer);
    if ($response->getStatusCode() !== 403 || strpos($response->getContent(), 'SW64_SECURITY_GUARD_CLONE_REQUIRES_HUMAN_ADMIN') === false) { echo json_encode(['clone_status' => $response->getStatusCode(), 'errors' => json_decode($response->getContent(), true)['errors'] ?? []]) . PHP_EOL; }
    ensure02($response->getStatusCode() === 403 && strpos($response->getContent(), 'SW64_SECURITY_GUARD_CLONE_REQUIRES_HUMAN_ADMIN') !== false, 'Real product-create user cannot invoke clone action');
    $response = adminHttp02('/api/_action/system-config', 'POST', ['StPiGhShopware64SecurityGuard.config.approvedWebhookIds' => Uuid::randomHex()], $editorBearer);
    ensure02($response->getStatusCode() === 403 && strpos($response->getContent(), 'SW64_SECURITY_GUARD_CONFIG_REQUIRES_HUMAN_ADMIN') !== false, 'Real config-write user cannot bypass guard through action internal SystemSource');
    $connection->executeStatement("UPDATE `user` SET password = ? WHERE username = 'admin'", [password_hash($password, PASSWORD_BCRYPT)]);
    $adminLogin = adminHttp02('/api/oauth/token', 'POST', ['grant_type' => 'password', 'client_id' => 'administration', 'username' => 'admin', 'password' => $password]);
    $adminData = json_decode($adminLogin->getContent(), true);
    ensure02($adminLogin->getStatusCode() === 200 && isset($adminData['access_token']), 'Human full admin fixture receives normal OAuth token');
    $adminBearer = $adminData['access_token'];
    $taxId = $connection->fetchOne('SELECT LOWER(HEX(id)) FROM tax LIMIT 1');
    if (!$taxId) { $taxId = Uuid::randomHex(); $kernel->getContainer()->get('tax.repository')->create([['id' => $taxId, 'name' => 'Synthetic tax', 'taxRate' => 19]], $system); }
    $productId = Uuid::randomHex();
    $kernel->getContainer()->get('product.repository')->create([['id' => $productId, 'name' => 'Synthetic clone fixture', 'productNumber' => $productId, 'stock' => 10, 'taxId' => $taxId, 'price' => [['currencyId' => Defaults::CURRENCY, 'net' => 10, 'gross' => 11.9, 'linked' => false]]]], $system);
    $response = adminHttp02('/api/_action/clone/product/' . $productId, 'POST', ['overwrites' => ['productNumber' => Uuid::randomHex()]], $adminBearer);
    ensure02($response->getStatusCode() === 200 && isset(json_decode($response->getContent(), true)['id']), 'Human full admin can still clone ordinary product');
    $response = adminHttp02('/api/_action/system-config', 'POST', ['StPiGhShopware64SecurityGuard.config.approvedWebhookIds' => ''], $adminBearer);
    ensure02($response->getStatusCode() === 204, 'Human full admin can still manage security configuration');
    $contactSchemaResponse = adminHttp02('/api/_action/system-config/schema?domain=StPiGhShopware64SecurityGuard.config', 'GET', [], $adminBearer);
    $contactSchema = json_decode($contactSchemaResponse->getContent(), true);
    $provider = $contactSchema[0]['elements'][0]['config'] ?? [];
    ensure02($contactSchemaResponse->getStatusCode() === 200 && ($provider['componentName'] ?? null) === 'sw-text-preview'
        && strpos($provider['text'] ?? '', 'mailto:post@stefanpilz.ltd') !== false
        && strpos($provider['text'] ?? '', 'https://wa.me/4915906787569') !== false,
        'Actual configuration API exposes provider contact card with email and WhatsApp actions first');
    ensure02(count($contactSchema[1]['elements'] ?? []) === 9, 'Original nine security settings remain available after provider contact card');

    $statePath = '/api/_action/state-machine/order/' . $orders['owner']['id'] . '/state';
    $response = adminHttp02($statePath, 'GET', [], $editorBearer);
    ensure02($response->getStatusCode() === 403 && strpos($response->getContent(), 'SW64_SECURITY_GUARD_STATE_MACHINE_PRIVILEGE_REQUIRED') !== false, 'Restricted OAuth user cannot read order transitions without order read privilege');
    $response = adminHttp02($statePath . '/cancel', 'POST', [], $editorBearer);
    ensure02($response->getStatusCode() === 403 && strpos($response->getContent(), 'SW64_SECURITY_GUARD_STATE_MACHINE_PRIVILEGE_REQUIRED') !== false, 'Restricted OAuth user cannot change order status without order update privilege');
    $response = adminHttp02($statePath, 'GET', [], $adminBearer);
    ensure02($response->getStatusCode() === 200, 'Human full admin can still list actual order transitions');

    $salesContext = $kernel->getContainer()->get(SalesChannelContextFactory::class)->create(Uuid::randomHex(), $channelId);
    $domains = $salesContext->getSalesChannel()->getDomains();
    $domain = $domains && $domains->first() ? rtrim($domains->first()->getUrl(), '/') : null;
    if ($domain === null) { throw new RuntimeException('Fresh basic setup needs a storefront domain for form validation tests.'); }
    $response = http02('/store-api/account/recovery-password', 'POST', ['email' => Uuid::randomHex() . '@example.invalid', 'storefrontUrl' => $domain]);
    ensure02($response->getStatusCode() === 200 && strpos($response->getContent(), 'CUSTOMER_NOT_FOUND') === false, 'Actual recovery endpoint returns generic success for unknown customer');
    $response = http02('/store-api/account/recovery-password', 'POST', ['email' => $customers['owner']['email'], 'storefrontUrl' => $domain]);
    ensure02($response->getStatusCode() === 200, 'Actual recovery endpoint still processes known customer');

    $newsletterEmail = Uuid::randomHex() . '@example.invalid';
    $config->set('core.newsletter.doubleOptIn', true, $channelId);
    $response = http02('/store-api/newsletter/subscribe', 'POST', ['email' => $newsletterEmail, 'option' => 'direct', 'storefrontUrl' => $domain]);
    $status = $connection->fetchOne('SELECT status FROM newsletter_recipient WHERE email = ?', [$newsletterEmail]);
    ensure02($response->getStatusCode() === 204 && $status === 'notSet', 'Client direct newsletter request cannot bypass configured channel double opt in');

    $seoTwig = $kernel->getContainer()->get('sw64_test.seo_twig');
    ensure02($seoTwig->hasExtension(StPiGh\Shopware64SecurityGuard\Twig\SafeCallbackExtension::class) && $seoTwig->createTemplate('{{ [1,2]|map(v => v + 1)|join }}')->render([]) === '23', 'Actual factory created SEO Twig environment preserves safe arrow expressions');
    $blocked = false;
    try { $seoTwig->createTemplate('{{ ["synthetic"]|map("strtoupper")|join }}')->render([]); } catch (Twig\Error\RuntimeError $exception) { $blocked = true; }
    ensure02($blocked, 'Actual separate SEO Twig environment refuses PHP callback names');

    $beforeLogs = (int) $connection->fetchOne("SELECT COUNT(*) FROM log_entry WHERE channel = 'business_events'");
    $sqlHandler = $kernel->getContainer()->get('sw64_test.sql_handler');
    $sqlHandler->handle(['message' => 'Synthetic sensitive event fixture', 'level' => 400, 'level_name' => 'ERROR', 'channel' => 'business_events', 'context' => ['fixture' => true], 'extra' => [], 'datetime' => new DateTimeImmutable()]);
    ensure02($sqlHandler instanceof StPiGh\Shopware64SecurityGuard\Logging\PrivateBusinessEventHandler && (int) $connection->fetchOne("SELECT COUNT(*) FROM log_entry WHERE channel = 'business_events'") === $beforeLogs, 'Actual SQL handler does not persist sensitive business event records');

    $cart = new Shopware\Core\Checkout\Cart\Cart('synthetic', Uuid::randomHex());
    foreach (['split-a', 'split-b'] as $lineId) {
        $item = new Shopware\Core\Checkout\Cart\LineItem\LineItem($lineId, 'product', $productId, 3);
        $item->setLabel('Synthetic split quantity fixture');
        $item->setPrice(new CalculatedPrice(10, 30, new CalculatedTaxCollection(), new TaxRuleCollection(), 3));
        $item->setQuantityInformation((new Shopware\Core\Checkout\Cart\LineItem\QuantityInformation())->setMaxPurchase(5));
        $cart->add($item);
    }
    $cartErrors = $kernel->getContainer()->get('sw64_test.cart_validator')->validate($cart, $salesContext);
    $quantityErrors = array_values(array_filter($cartErrors, static function ($error): bool { return $error instanceof StPiGh\Shopware64SecurityGuard\Cart\CombinedQuantityError; }));
    ensure02(count($quantityErrors) === 1 && $quantityErrors[0]->blockOrder(), 'Installed cart validator blocks combined quantity across distinct references to the same product');

    $searchResponse = http02('/store-api/search', 'POST', ['search' => str_repeat('ä', 301)]);
    ensure02($searchResponse->getStatusCode() === 200, 'Actual product search accepts bounded Unicode term');
    $searchResponse = http02('/store-api/search', 'POST', ['search' => ['nested' => ['invalid']]]);
    ensure02($searchResponse->getStatusCode() === 400, 'Actual product search rejects nested term before core conversion');
    unset($editorData, $editorBearer, $adminData, $adminBearer);

    $receiver = getenv('SW64_WEBHOOK_CAPTURE_URL') ?: 'http://127.0.0.1:8765/hooks';
    if (!in_array(parse_url($receiver, PHP_URL_HOST), ['127.0.0.1', 'localhost', 'sw64-webhook-capture'], true)) { throw new RuntimeException('Only a local synthetic webhook receiver is allowed.'); }
    $capture = getenv('SW64_CAPTURE_PATH') ?: $project . '/var/webhooks.jsonl';
    $received = static function () use ($capture): int { clearstatcache(true, $capture); return is_file($capture) ? count(file($capture, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) : 0; };
    $dispatcher = $kernel->getContainer()->get('sw64_test.webhook_dispatcher');
    $clientProperty = new ReflectionProperty($dispatcher, 'guzzle'); $clientProperty->setAccessible(true);
    ensure02($clientProperty->getValue($dispatcher) instanceof StPiGh\Shopware64SecurityGuard\Webhook\GuardedWebhookClient, 'Real synchronous webhook dispatcher uses guarded transport');
    $workerProperty = new ReflectionProperty($dispatcher, 'isAdminWorkerEnabled'); $workerProperty->setAccessible(true); $workerProperty->setValue($dispatcher, true);
    $handler = $kernel->getContainer()->get('sw64_test.webhook_handler');
    $clientProperty = new ReflectionProperty($handler, 'client'); $clientProperty->setAccessible(true);
    ensure02($clientProperty->getValue($handler) instanceof StPiGh\Shopware64SecurityGuard\Webhook\GuardedWebhookClient, 'Real queue webhook handler uses guarded transport');
    $hookId = Uuid::randomHex();
    $kernel->getContainer()->get('webhook.repository')->create([['id' => $hookId, 'name' => 'Synthetic reviewed fixture', 'url' => $receiver, 'eventName' => 'customer.written', 'active' => true]], $system);
    $dispatcher->clearInternalWebhookCache();
    try {
        $config->set('StPiGhShopware64SecurityGuard.config.approvedWebhookIds', '');
        $before = $received();
        $kernel->getContainer()->get('customer.repository')->update([['id' => $customers['owner']['id'], 'firstName' => 'Unapproved fixture']], $system);
        ensure02($received() === $before, 'Existing unapproved webhook emits no HTTP request during actual DAL event');
        $config->set('StPiGhShopware64SecurityGuard.config.approvedWebhookIds', $hookId);
        $kernel->getContainer()->get('customer.repository')->update([['id' => $customers['owner']['id'], 'firstName' => 'Approved fixture']], $system);
        ensure02($received() === $before + 1, 'Reviewed synchronous webhook reaches only owned local receiver');
        $config->set('StPiGhShopware64SecurityGuard.config.approvedWebhookIds', '');
        $kernel->getContainer()->get('customer.repository')->update([['id' => $customers['owner']['id'], 'firstName' => 'Revoked fixture']], $system);
        ensure02($received() === $before + 1, 'Revocation stops next delivery without restarting cached dispatcher');
        $config->set('Sw64SecurityGuard.config.approvedWebhookIds', $hookId);
        $config->delete('StPiGhShopware64SecurityGuard.config.approvedWebhookIds');
        $legacyBefore = $received();
        $kernel->getContainer()->get('customer.repository')->update([['id' => $customers['owner']['id'], 'firstName' => 'Legacy approved fixture']], $system);
        ensure02($received() === $legacyBefore + 1, 'Renamed webhook transport preserves persisted legacy approval if the new row is absent');
        $config->set('StPiGhShopware64SecurityGuard.config.approvedWebhookIds', '');
        $kernel->getContainer()->get('customer.repository')->update([['id' => $customers['owner']['id'], 'firstName' => 'New explicit revocation fixture']], $system);
        ensure02($received() === $legacyBefore + 1, 'Explicit new webhook revocation overrides legacy approval in actual transport');
        $config->delete('Sw64SecurityGuard.config.approvedWebhookIds');
        $connection->insert('system_config', ['id' => Uuid::randomBytes(), 'configuration_key' => 'STPiGhShopware64SecurityGuard.config.approvedWebhookIds', 'configuration_value' => json_encode(['_value' => $hookId]), 'sales_channel_id' => null, 'created_at' => date(Defaults::STORAGE_DATE_TIME_FORMAT)]);
        $caseBefore = $received();
        $kernel->getContainer()->get('customer.repository')->update([['id' => $customers['owner']['id'], 'firstName' => 'Canonical empty wins fixture']], $system);
        ensure02($received() === $caseBefore, 'Canonical empty webhook approval overrides uppercase legacy row under actual MySQL collation');
        $connection->executeStatement('DELETE FROM system_config WHERE BINARY configuration_key = ? AND sales_channel_id IS NULL', ['StPiGhShopware64SecurityGuard.config.approvedWebhookIds']);
        $kernel->getContainer()->get('customer.repository')->update([['id' => $customers['owner']['id'], 'firstName' => 'Uppercase legacy approval fixture']], $system);
        ensure02($received() === $caseBefore + 1, 'Uppercase 0.4.0 approval is preserved when the canonical row is absent');
        $connection->executeStatement('DELETE FROM system_config WHERE BINARY configuration_key = ? AND sales_channel_id IS NULL', ['STPiGhShopware64SecurityGuard.config.approvedWebhookIds']);
        $config->set('StPiGhShopware64SecurityGuard.config.approvedWebhookIds', '');
        foreach ([false, true, false] as $approved) {
            $config->set('StPiGhShopware64SecurityGuard.config.approvedWebhookIds', $approved ? $hookId : '');
            $eventId = Uuid::randomHex();
            $message = new Shopware\Core\Framework\Webhook\Message\WebhookEventMessage($eventId, ['source' => ['eventId' => $eventId, 'url' => 'https://shop.example.test'], 'data' => ['event' => 'customer.written', 'payload' => ['fixture' => true]]], null, $hookId, '6.4.16.0', $receiver);
            $kernel->getContainer()->get('webhook_event_log.repository')->create([['id' => $eventId, 'webhookName' => 'Synthetic fixture', 'eventName' => 'customer.written', 'deliveryStatus' => 'queued', 'url' => $receiver, 'serializedWebhookMessage' => serialize($message)]], $system);
            $count = $received(); $handler->handle($message);
            ensure02($received() === $count + ($approved ? 1 : 0), $approved ? 'Actual queued approved webhook reaches owned local receiver' : 'Actual queued webhook suppressed when approval missing or revoked');
        }
    } finally {
        $config->set('StPiGhShopware64SecurityGuard.config.approvedWebhookIds', '');
        $kernel->getContainer()->get('webhook.repository')->delete([['id' => $hookId]], $system);
        $dispatcher->clearInternalWebhookCache();
    }
    $extractor = $kernel->getContainer()->get('sw64_test.plugin_extractor');
    ensure02($extractor instanceof StPiGh\Shopware64SecurityGuard\Extension\SafePluginExtractor, 'Actual extension extraction service applies XML preflight');

    $record = ['core' => '6.4.16.0', 'php' => PHP_VERSION, 'fixture' => 'fresh isolated synthetic installation; offline invoice handler; no live payment provider', 'checks' => $checks, 'production' => false];
    file_put_contents($project . '/var/kernel-checks.json', json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    echo json_encode(['passed' => count($checks), 'checks' => $checks], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    file_put_contents($project . '/var/kernel-checks.json', json_encode(['core' => '6.4.16.0', 'php' => PHP_VERSION, 'checks' => $checks, 'error' => $e->getMessage(), 'production' => false], JSON_PRETTY_PRINT) . PHP_EOL);
    throw $e;
}
