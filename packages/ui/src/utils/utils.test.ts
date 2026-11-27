import { describe, expect, it } from 'vitest';
import { configureLocale, formatDate, formatDateTime, isoDay, parseDate, toLocalInput } from './dates';
import { applyMask, documentProblem, isCnpj, isCpf } from './masks';
import { centsToInput, formatCents, toCents, typeMoney } from './money';

describe('money', () => {
  it('digita como app de banco e guarda centavos', () => {
    expect(typeMoney('123456')).toBe('1.234,56');
    expect(typeMoney('5')).toBe('0,05');
    expect(typeMoney('-1000', true)).toBe('-10,00');
    expect(typeMoney('-1000')).toBe('10,00');
    expect(toCents('1.234,56')).toBe(123456);
    expect(toCents('1234.56')).toBe(123456);
    expect(toCents('')).toBeNull();
    expect(centsToInput(123456)).toBe('1.234,56');
    expect(centsToInput(-5)).toBe('-0,05');
    expect(formatCents(123456).replace(/\s/g, ' ')).toBe('R$ 1.234,56');
    expect(formatCents(null)).toBe('—');
  });
});

describe('masks', () => {
  it('formata CPF, CNPJ, telefone e CEP', () => {
    expect(applyMask('12345678909', 'cpf')).toBe('123.456.789-09');
    expect(applyMask('11222333000181', 'cnpj')).toBe('11.222.333/0001-81');
    expect(applyMask('11222333000181', 'cpf_cnpj')).toBe('11.222.333/0001-81');
    expect(applyMask('1234', 'cpf_cnpj')).toBe('123.4');
    expect(applyMask('51999998888', 'phone')).toBe('(51) 99999-8888');
    expect(applyMask('5133334444', 'phone')).toBe('(51) 3333-4444');
    expect(applyMask('90010000', 'cep')).toBe('90010-000');
  });

  it('valida os dígitos de CPF e CNPJ', () => {
    expect(isCpf('123.456.789-09')).toBe(true);
    expect(isCpf('123.456.789-00')).toBe(false);
    expect(isCpf('111.111.111-11')).toBe(false);
    expect(isCnpj('11.222.333/0001-81')).toBe(true);
    expect(isCnpj('11.222.333/0001-80')).toBe(false);
    expect(documentProblem('123.456.789-00', 'cpf_cnpj')).toBe('CPF inválido.');
    expect(documentProblem('123.456', 'cpf')).toBeNull();
  });
});

describe('dates', () => {
  it('mostra a data no fuso de Brasília sem trocar o dia', () => {
    expect(formatDate('2026-11-26')).toBe('26/11/2026');
    expect(formatDate('2026-11-26 02:00:00')).toBe('25/11/2026');
    expect(formatDate(null)).toBe('—');
    expect(parseDate('lixo')).toBeNull();
    expect(isoDay(new Date(2026, 0, 5))).toBe('2026-01-05');
  });

  it('a API manda em UTC e a tela mostra no fuso da pessoa, que vem do /me (ADR-033)', () => {
    configureLocale('America/Mexico_City', 'pt-BR');
    expect(formatDateTime('2026-11-25T01:30:00+00:00').replace(',', '')).toBe('24/11/2026 19:30');
    expect(toLocalInput('2026-11-25T01:30:00+00:00')).toBe('2026-11-24T19:30');
    // Data sem hora não tem fuso.
    expect(formatDate('2026-11-26')).toBe('26/11/2026');
    configureLocale('America/Sao_Paulo', 'pt-BR');
    expect(toLocalInput('2026-11-25T01:30:00Z')).toBe('2026-11-24T22:30');
    expect(toLocalInput(null)).toBe('');
  });
});
