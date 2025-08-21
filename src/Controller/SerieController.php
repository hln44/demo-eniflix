<?php

namespace App\Controller;

use App\Entity\Serie;
use App\Form\SerieType;
use App\Repository\SerieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/serie', name: 'serie')]
#[IsGranted('ROLE_USER')]
final class SerieController extends AbstractController
{
//    #[Route('/serie', name: 'app_serie')]
//    public function index(EntityManagerInterface $em): Response
//    {
//        $serie = new Serie();
//        $serie->setName('One piece')
//            ->setStatus('Returning')
//            ->setGenre('Animé')
//            ->setFirstAirDate(new \DateTime('1999-10-20'))
//            ->setDateCreated(new \DateTime());
//
//        $em->persist($serie);
//        $em->flush();
//
//        return new Response('Une série a été créée');
//    }

    #[Route('/list/{page}',name: '_list',requirements: ['page' => '\d+'],defaults: ['page' => 1], methods: ['GET'])]
    public function list(SerieRepository $serieRepository,int $page,ParameterBagInterface $parameter): Response
    {
//        $series = $serieRepository->findAll();

        $nbPerPage = $parameter->get('serie')['nb_max'];
        $offset = ($page - 1) * $nbPerPage;
        $criterias = [
//        'status'=>'Returning',
//        'genre'=>'Drama'
    ];
//        $series = $serieRepository->findBy(
//            $criterias,
//        [
//            'popularity'=>'DESC',
//        ],
//        $nbPerPage,
//        $offset,
//        );
        $series = $serieRepository->getSerieWithSeasons($nbPerPage,$offset);

        $total = $serieRepository->count($criterias);
        $totalPages = ceil($total/$nbPerPage);

        return $this->render('serie/list.html.twig', [
            'series' => $series,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    #[Route('/list-custom',name:'_custom_list')]
public function listCustom(SerieRepository $serieRepository) : Response
    {
        $series = $serieRepository->findSeriesCustom(400,8);
//        $series = $serieRepository->findSeriesWithDQL(400,8);
//        $series = $serieRepository->getSeriesWithSQL(400,8);

        return $this->render('serie/list.html.twig',[
            'series' => $series,
            'page' => 1,
            'totalPages' => 10,
        ]);
    }



    #[Route('/detail/{id}', name: '_detail',requirements: ['id'=>'\d+'])]
    public function detail(Serie $serie): Response
    {
        return $this->render('serie/detail.html.twig', [
            'serie' => $serie
        ]);
    }


    #[Route('/create',name:'_create')]
    #[IsGranted("ROLE_ADMIN")]
    public function create(Request $request,EntityManagerInterface $em,SluggerInterface $slugger,ParameterBagInterface $parameterBag): Response
    {
        $serie = new Serie();
        $form = $this->createForm(SerieType::class,$serie);

        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()){


            $file = $form->get('poster_file')->getData();
            if ($file instanceof UploadedFile) {
                $name = $slugger->slug($serie->getName(). '-' . uniqid() . '.' . $file->guessExtension());
                $dir = $parameterBag->get('serie')['poster_dir'];
                $file->move($dir,$name);


                $serie->setPoster($name);

            }


            $em->persist($serie);
            $em->flush();

            $this->addFlash('success','Une série a été ajoutée avec succès');
            return $this->redirectToRoute('serie_detail',['id'=>$serie->getId()]);
        }

        return $this-> render('serie/edit.html.twig',[
            'serie_form' => $form,
        ]);
    }

    #[Route('/update/{id}',name:'_update',requirements: ['id'=>'\d+'])]
    #[IsGranted("ROLE_ADMIN")]
    public function update(Serie $serie,Request $request,EntityManagerInterface $em, SluggerInterface $slugger,ParameterBagInterface $parameterBag): Response
    {
        $form = $this->createForm(SerieType::class,$serie);

        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()){

            $file = $form->get('poster_file')->getData();
            if ($file instanceof UploadedFile) {
                $name = $slugger->slug($serie->getName(). '-' . uniqid() . '.' . $file->guessExtension());
                $dir = $parameterBag->get('serie')['poster_dir'];
                $file->move($dir,$name);
                if ($serie->getPoster() && file_exists($dir.'/'.$serie->getPoster())) {
                    unlink($dir.'/'.$serie->getPoster());
                }

                $serie->setPoster($name);
            }





//            $em->persist($serie); =>inutile pour une MAJ
            $em->flush();

            $this->addFlash('success','Une mise à jour a été réalisée avec succès');
            return $this->redirectToRoute('serie_detail',['id'=>$serie->getId()]);
        }

        return $this-> render('serie/edit.html.twig',[
            'serie_form' => $form,
        ]);
    }

    #[Route('/delete/{id}', name: '_delete', requirements: ['id' => '\d+'])]
    #[IsGranted("ROLE_ADMIN")]
    public function delete(Serie $serie, EntityManagerInterface $em, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete'.$serie->getId(), $request->get('token'))) {
            $em->remove($serie);
            $em->flush();

            $this->addFlash('success', 'La série a été supprimée');
        } else {
            $this->addFlash('danger', 'Suppression impossible');
        }

        return $this->redirectToRoute('serie_list');
    }



}