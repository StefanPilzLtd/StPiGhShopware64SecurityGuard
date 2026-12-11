<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Security;

use Shopware\Core\Framework\Plugin\Exception\PluginExtractionException;

/** A bounded, non-expanding preflight before an uploaded extension is extracted. */
final class XmlPackageInspector
{
    public function inspect(\ZipArchive $archive): void
    {
        if ($archive->numFiles > 20000) { $this->deny(); }
        $total = 0;
        $root = null;
        for ($i = 0; $i < $archive->numFiles; ++$i) {
            $stat = $archive->statIndex($i);
            if (!$stat || $stat['name'] === '' || $stat['name'][0] === '/' || strpos($stat['name'], '\\') !== false
                || strpos($stat['name'], "\0") !== false || in_array('..', explode('/', $stat['name']), true)) { $this->deny(); }
            $entryRoot = explode('/', $stat['name'])[0];
            $root = $root ?? $entryRoot;
            if (!preg_match('/\A[A-Za-z0-9_-]+\z/D', $root) || $entryRoot !== $root) { $this->deny(); }
            $operatingSystem = 0; $attributes = 0;
            if ($archive->getExternalAttributesIndex($i, $operatingSystem, $attributes)
                && $operatingSystem === 3 && (($attributes >> 16) & 0170000) === 0120000) { $this->deny(); }
            if (!preg_match('/\.(?:xml|xsd)$/i', $stat['name'])) { continue; }
            $total += $stat['size'];
            if ($stat['size'] > 10485760 || $total > 33554432) { $this->deny(); }
            $xml = $archive->getFromIndex($i, 10485761);
            if (!is_string($xml)) { $this->deny(); }
            $this->inspectXml($xml);
        }
    }

    public function inspectXml(string $xml): void
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $document = new \DOMDocument();
            $document->resolveExternals = false;
            $document->substituteEntities = false;
            $document->validateOnParse = false;
            if (!$document->loadXML($xml, LIBXML_NONET) || $document->doctype !== null) { $this->deny(); }
            foreach ($document->getElementsByTagName('*') as $element) {
                if ($element->namespaceURI === 'http://www.w3.org/2001/XInclude') { $this->deny(); }
                if ($element->namespaceURI === 'http://www.w3.org/2001/XMLSchema'
                    && in_array($element->localName, ['import', 'include', 'redefine'], true)) { $this->deny(); }
            }
            $xpath = new \DOMXPath($document);
            if ($xpath->query('//processing-instruction()')->length > 0) { $this->deny(); }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function deny(): void { throw new PluginExtractionException('SW64_SECURITY_GUARD_UNSAFE_EXTENSION_XML'); }
}
