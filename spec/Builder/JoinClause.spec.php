<?php

use BlitzPHP\Database\Builder\BaseBuilder;
use BlitzPHP\Database\Spec\Mock\MockConnection;

describe("Database / Query Builder : Join bindings", function() {

    beforeEach(function() {
        $this->builder = new BaseBuilder(new MockConnection([]));
    });

    it("conserve les conditions JOIN avant les conditions WHERE, y compris lors du comptage", function() {
        $builder = $this->builder->testMode()
            ->from('users u')
            ->leftJoin('auth_identities ai', function($join) {
                $join->on('ai.user_id', '=', 'u.id')
                    ->where('ai.type', '=', 'email_password');
            })
            ->where('u.system', 0);

        expect($builder->getBindings())->toBe(['email_password', 0]);
        expect($builder->toRawSql())->toBe(
            'SELECT * FROM users AS u LEFT JOIN auth_identities AS ai ON ai.user_id = u.id AND ai.type = \'email_password\' WHERE u.system = 0'
        );
        expect($builder->count())->toBe(
            'SELECT COUNT(*) AS count_value FROM users AS u LEFT JOIN auth_identities AS ai ON ai.user_id = u.id AND ai.type = ? WHERE u.system = ?'
        );
    });

    it("récupère les liaisons issues des conditions de jointure imbriquées et de type « IN » dans l'ordre", function() {
        $builder = $this->builder->testMode()
            ->from('users u')
            ->leftJoin('auth_identities ai', function($join) {
                $join->on('ai.user_id', '=', 'u.id')
                    ->where(function($join) {
                        $join->where('ai.type', '=', 'email_password')
                            ->whereIn('ai.status', [2, 3], 'or');
                    });
            })
            ->where('u.system', 0);

        expect($builder->getBindings())->toBe(['email_password', 2, 3, 0]);
        expect($builder->toRawSql())->toBe(
            'SELECT * FROM users AS u LEFT JOIN auth_identities AS ai ON ai.user_id = u.id AND (ai.type = \'email_password\' OR ai.status IN (2, 3)) WHERE u.system = 0'
        );
    });

    it("place les liaisons de jointure brutes et structurées avant les liaisons WHERE", function() {
        $builder = $this->builder->testMode()
            ->from('users u')
            ->joinRaw('profiles p', 'p.user_id = u.id AND p.active = ?', [1])
            ->leftJoin('auth_identities ai', function($join) {
                $join->on('ai.user_id', '=', 'u.id')
                    ->where('ai.type', '=', 'email_password');
            })
            ->where('u.system', 0);

        expect($builder->getBindings())->toBe([1, 'email_password', 0]);
        expect($builder->toRawSql())->toBe(
            'SELECT * FROM users AS u INNER JOIN profiles p ON p.user_id = u.id AND p.active = 1 LEFT JOIN auth_identities AS ai ON ai.user_id = u.id AND ai.type = \'email_password\' WHERE u.system = 0'
        );
    });
});
