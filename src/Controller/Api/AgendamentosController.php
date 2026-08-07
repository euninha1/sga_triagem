<?php

declare(strict_types=1);

/*
 * This file is part of the NovoSGA project.
 *
 * (c) Rogerio Lino <rogeriolino@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Controller\Api;

use App\Entity\Agendamento;
use App\Form\Api\AgendamentoType;
use App\Service\AtendimentoService;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @extends ApiCrudController<Agendamento>
 *
 * @author Rogério Lino <rogeriolino@gmail.com>
 */
#[Route('/api/agendamentos')]
class AgendamentosController extends ApiCrudController
{
    use Actions\GetTrait;
    use Actions\FindTrait;
    use Actions\DeleteTrait; // hablita deletar /api/agendamentos/{id}  


    public function getEntityName(): string
    {
        return Agendamento::class;
    }

    #[Route('', methods: ['POST'])]
    public function post(
        Request $request,
        AtendimentoService $atendimentoService,
    ): Response {
        $json = $request->getContent();
        $object = json_decode($json, true);
        $agendamento = new \App\Entity\Agendamento();

        $documento = $object['cliente']['documento'] ?? null;
        if ($documento) {
            $clienteTemp = new \App\Entity\Cliente();
            $clienteTemp->setDocumento($documento);
            $clienteExistente = $atendimentoService->getClienteValido($clienteTemp);

            if ($clienteExistente && $clienteExistente->getId()) {
                $agendamento->setCliente($clienteExistente);
            }
        }

        $form = $this
            ->createForm(AgendamentoType::class, $agendamento)
            ->submit($object);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $message = 'Formulário inválido';

            foreach ($form->getErrors(true) as $error) {
                $message .= ': ' . $error->getMessage();
                break;
            }

            throw new \Exception($message);
        }

        $clienteValido = $atendimentoService->getClienteValido($agendamento->getCliente());

        if (!$clienteValido) {
            throw new \Exception('Favor preencher os dados do cliente.');
        }

        $agendamento->setCliente($clienteValido);

        $atendimentoService->checkServicoUnidade($agendamento->getUnidade(), $agendamento->getServico());

        $em = $this->getManager();
        $em->persist($agendamento);
        $em->flush();

        return $this->json($agendamento);
    }

    #[Route('/{id}', methods: ['PUT'])]
    public function put(Request $request, int $id): Response
    {
        $agendamento = $this->getRepository()->find($id);

        if (!$agendamento) {
            throw new NotFoundHttpException();
        }

        $json = $request->getContent();
        $object = json_decode($json, true);

        if (isset($object['data'])) {
            $agendamento->setData(new \DateTime($object['data']));
        }

        if (isset($object['hora'])) {
            $agendamento->setHora(new \DateTime($object['hora']));
        }

        if (isset($object['unidade']['id'])) {
            $unidade = $this->getManager()->getRepository(\App\Entity\Unidade::class)->find($object['unidade']['id']);
            if (!$unidade) {
                throw new \Exception('Unidade informada não encontrada.');
            }
            $agendamento->setUnidade($unidade);
        }

        if (isset($object['servico']['id'])) {
            $servico = $this->getManager()->getRepository(\App\Entity\Servico::class)->find($object['servico']['id']);
            if (!$servico) {
                throw new \Exception('Serviço informado não encontrado.');
            }
            $agendamento->setServico($servico);
        }

        return $this->update($agendamento);
    }
}