<?php
/**
 * @author     Jan Schneider <jan@horde.org>
 * @license    http://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @category   Horde
 * @package    Util
 * @subpackage UnitTests
 */

class Horde_Util_VariablesTest extends \PHPUnit\Framework\TestCase
{
    public function testRemove()
    {
        $vars = new Horde_Variables(array(
           'a' => 'a',
           'b' => 'b',
           'c' => array(1, 2, 3),
           'd' => array(
               'z' => 'z',
               'y' => array(
                   'f' => 'f',
                   'g' => 'g'
               )
           )
        ));

        $vars->remove('a');
        $vars->remove('d[y][g]');

        $this->assertNull($vars->a);
        $this->assertEquals('b', $vars->b);
        $this->assertEquals(array(1, 2, 3), $vars->c);
        $this->assertEquals(
            array('z' => 'z',
                  'y' => array('f' => 'f')),
            $vars->d
        );
    }

    public function testFilter()
    {
        $vars = new Horde_Variables(array(
            'a' => '<b>Bold</b> & "double" \'single\'',
            'b' => array('x' => '<i>x</i>', 'y' => array('"y"', 1, null, new stdClass())),
            'c' => 'unclosed <script',
            'd' => '1 < 2'
        ));

        $this->assertSame('Bold & &#34;double&#34; &#39;single&#39;', $vars->filter('a'));
        $this->assertSame(
            array('x' => 'x', 'y' => array('&#34;y&#34;', '1', '', false)),
            $vars->filter('b')
        );
        $this->assertSame('unclosed ', $vars->filter('c'));
        $this->assertSame('1 < 2', $vars->filter('d'));
        $this->assertNull($vars->filter('e'));
    }
}
