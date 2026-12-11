<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Twig;

use Shopware\Core\Framework\Adapter\Twig\Node\FeatureCallSilentToken;
use Shopware\Core\Framework\Adapter\Twig\TokenParser\FeatureFlagCallTokenParser;
use Twig\Token;

final class SafeFeatureTokenParser extends FeatureFlagCallTokenParser
{
    public function parse(Token $token): FeatureCallSilentToken
    {
        $stream = $this->parser->getStream();
        $flag = $stream->expect(Token::STRING_TYPE);
        $stream->expect(Token::BLOCK_END_TYPE);
        $body = $this->parser->subparse([$this, 'decideBlockEnd'], true);
        $stream->expect(Token::BLOCK_END_TYPE);

        return new SafeFeatureNode($flag->getValue(), $body, $flag->getLine(), $this->getTag());
    }
}
