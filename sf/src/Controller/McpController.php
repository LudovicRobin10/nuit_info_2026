<?php

namespace App\Controller;

use App\Service\McpAssistantService;
use App\Service\McpService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class McpController extends AbstractController
{
    private const SERVER_NAME = 'musee-2046-mcp';
    private const SERVER_VERSION = '1.0.0';
    private const PROTOCOL_VERSION = '2024-11-05';
    private const API_KEY_HEADER = 'X-MCP-Key';

    public function __construct(
        private readonly McpService $mcp,
        private readonly McpAssistantService $assistant,
    ) {
    }

    #[Route('/api/mcp', name: 'mcp_endpoint', methods: ['POST'])]
    public function handle(Request $request): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return $this->jsonRpcError(null, -32000, 'Clé API invalide ou manquante.', 401);
        }

        $body = json_decode($request->getContent(), true);
        if (!is_array($body) || !isset($body['method'])) {
            return $this->jsonRpcError($body['id'] ?? null, -32600, 'Requête JSON-RPC invalide.');
        }

        $id = $body['id'] ?? null;
        $method = $body['method'];
        $params = $body['params'] ?? [];

        return match ($method) {
            'initialize' => $this->handleInitialize($id, $params),
            'tools/list' => $this->handleToolsList($id),
            'tools/call' => $this->handleToolsCall($id, $params),
            'ping' => new JsonResponse(['jsonrpc' => '2.0', 'id' => $id, 'result' => []]),
            default => $this->jsonRpcError($id, -32601, "Méthode inconnue : $method"),
        };
    }

    #[Route('/api/mcp/playground', name: 'mcp_playground', methods: ['GET'])]
    public function playground(): Response
    {
        return $this->render('mcp/playground.html.twig');
    }

    #[Route('/api/mcp/chat', name: 'mcp_chat', methods: ['POST'], format: 'json')]
    public function chat(Request $request): JsonResponse
    {
        $request->setRequestFormat('json');

        $body = json_decode($request->getContent(), true);
        $question = trim($body['question'] ?? '');
        if ($question === '') {
            return new JsonResponse(['error' => 'Question vide.'], 400);
        }

        try {
            $response = $this->assistant->answer($question);
        } catch (\Throwable $e) {
            return new JsonResponse([
                'error' => 'Erreur interne : ' . $e->getMessage(),
                'message' => 'Une erreur est survenue. Réessayez.',
                'steps' => [],
                'cards' => [],
            ], 200);
        }

        return new JsonResponse($response);
    }

    private function authenticate(Request $request): bool
    {
        $key = $request->headers->get(self::API_KEY_HEADER);
        $expected = $_ENV['MCP_API_KEY'] ?? 'musee2046-mcp-secret';
        return $key !== null && hash_equals($expected, $key);
    }

    private function handleInitialize(mixed $id, array $params): JsonResponse
    {
        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => [
                'protocolVersion' => self::PROTOCOL_VERSION,
                'capabilities' => [
                    'tools' => ['listChanged' => false],
                ],
                'serverInfo' => [
                    'name' => self::SERVER_NAME,
                    'version' => self::SERVER_VERSION,
                ],
            ],
        ]);
    }

    private function handleToolsList(mixed $id): JsonResponse
    {
        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => [
                'tools' => $this->mcp->getToolDefinitions(),
            ],
        ]);
    }

    private function handleToolsCall(mixed $id, array $params): JsonResponse
    {
        $toolName = $params['name'] ?? '';
        $args = $params['arguments'] ?? [];

        $knownTools = array_column($this->mcp->getToolDefinitions(), 'name');
        if (!in_array($toolName, $knownTools, true)) {
            return $this->jsonRpcError($id, -32602, "Outil inconnu : $toolName");
        }

        try {
            $result = $this->mcp->callTool($toolName, $args);
        } catch (\Throwable $e) {
            return new JsonResponse([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'content' => [['type' => 'text', 'text' => 'Erreur : ' . $e->getMessage()]],
                    'isError' => true,
                ],
            ]);
        }

        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => [
                'content' => [$result],
            ],
        ]);
    }

    private function jsonRpcError(mixed $id, int $code, string $message, int $httpStatus = 200): JsonResponse
    {
        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => ['code' => $code, 'message' => $message],
        ], $httpStatus);
    }
}
